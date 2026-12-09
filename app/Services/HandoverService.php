<?php

namespace App\Services;

use App\Exceptions\HandoverException;
use App\Models\Merchant;
use App\Models\Notification;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service penerbitan dan validasi serah terima pesanan via QR Code/OTP (PBI-10 / SKF-10 & UC-12).
 */
class HandoverService
{
    public const DEFAULT_CODE_TTL_HOURS = 24;

    public const OTP_LENGTH = 6;

    public const QR_PREFIX = 'PK-QR-';

    /**
     * Menerbitkan kode serah terima unik (QR atau OTP) untuk pesanan berstatus paid.
     * Bersifat idempoten jika pesanan sudah memiliki kode aktif bertipe sama dan $forceRegenerate bernilai false.
     */
    public function issuePickupCode(
        Order $order,
        string $codeType = Order::CODE_TYPE_QR,
        ?int $ttlHours = null,
        ?Carbon $now = null,
        bool $forceRegenerate = false
    ): Order {
        $normalizedType = strtolower(trim($codeType));
        if (! in_array($normalizedType, [Order::CODE_TYPE_QR, Order::CODE_TYPE_OTP], true)) {
            throw HandoverException::invalidCodeType();
        }

        $effectiveTtlHours = $ttlHours ?? self::DEFAULT_CODE_TTL_HOURS;
        if ($effectiveTtlHours <= 0) {
            throw new \InvalidArgumentException('Masa berlaku kode serah terima harus lebih dari 0 jam.');
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');

        return DB::transaction(function () use ($order, $normalizedType, $effectiveTtlHours, $now, $forceRegenerate) {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->whereKey($order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                throw HandoverException::codeNotFound();
            }

            if ($lockedOrder->isCompleted()) {
                throw HandoverException::alreadyCompleted();
            }

            if (! $lockedOrder->isPaid()) {
                throw HandoverException::orderNotPaid($lockedOrder->status);
            }

            if (
                ! $forceRegenerate
                && $lockedOrder->hasValidPickupCode($now)
                && $lockedOrder->code_type === $normalizedType
            ) {
                return $lockedOrder;
            }

            $code = $this->generateUniqueCode($normalizedType);

            $lockedOrder->update([
                'pickup_code'            => $code,
                'code_type'              => $normalizedType,
                'pickup_code_issued_at'  => $now,
                'pickup_code_expires_at' => $now->copy()->addHours($effectiveTtlHours),
            ]);

            return $lockedOrder->fresh();
        }, 3);
    }

    /**
     * Memeriksa kepemilikan toko, status pesanan, dan masa berlaku kode serah terima.
     *
     * @throws HandoverException
     */
    public function checkEligibility(
        Order $order,
        Merchant $merchant,
        ?Carbon $now = null,
        ?Order $expectedOrder = null
    ): void {
        if ((int) $order->merchant_id !== (int) $merchant->id) {
            throw HandoverException::merchantMismatch();
        }

        if ($expectedOrder !== null && (int) $order->id !== (int) $expectedOrder->id) {
            throw HandoverException::orderMismatch();
        }

        if ($order->isCompleted()) {
            throw HandoverException::alreadyCompleted();
        }

        if (! $order->isPaid()) {
            throw HandoverException::orderNotPaid($order->status);
        }

        if (! $order->hasPickupCode()) {
            throw HandoverException::codeNotFound();
        }

        if ($order->isPickupCodeExpired($now)) {
            throw HandoverException::codeExpired();
        }
    }

    /**
     * Menormalkan input kode serah terima (hapus spasi dan samakan huruf kapital untuk QR).
     */
    public static function normalizePickupCode(string $pickupCode): string
    {
        $collapsed = preg_replace('/\s+/', '', trim($pickupCode)) ?? '';

        return strtoupper($collapsed);
    }

    /**
     * Memvalidasi kode QR/OTP dari sisi merchant dan menyelesaikan serah terima secara atomik.
     *
     * @throws HandoverException
     */
    public function verifyAndComplete(
        string $pickupCode,
        Merchant $merchant,
        User $verifier,
        ?Carbon $now = null,
        ?Order $expectedOrder = null
    ): Order {
        $normalizedCode = self::normalizePickupCode($pickupCode);
        if ($normalizedCode === '') {
            throw HandoverException::codeNotFound();
        }

        $now = $now ?? Carbon::now('Asia/Jakarta');

        return DB::transaction(function () use ($normalizedCode, $merchant, $verifier, $now, $expectedOrder) {
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->withPickupCode($normalizedCode)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder) {
                throw HandoverException::codeNotFound();
            }

            $this->checkEligibility($lockedOrder, $merchant, $now, $expectedOrder);

            $lockedOrder->update([
                'status'             => Order::STATUS_COMPLETED,
                'completed_at'       => $now,
                'pickup_verified_by' => $verifier->id,
            ]);

            $lockedOrder->loadMissing(['items.batch.product', 'merchant', 'user', 'pickupVerifier']);

            $this->sendCompletionNotification($lockedOrder);

            Log::info(sprintf(
                'PBI-10: Serah terima pesanan #%d (%s) diselesaikan oleh user #%d untuk merchant #%d.',
                $lockedOrder->id,
                $lockedOrder->code_type,
                $verifier->id,
                $merchant->id
            ));

            return $lockedOrder;
        }, 3);
    }

    /**
     * Menghasilkan nilai kode acak unik untuk QR atau OTP 6 digit.
     */
    protected function generateUniqueCode(string $codeType): string
    {
        for ($attempt = 0; $attempt < 20; $attempt++) {
            $candidate = $codeType === Order::CODE_TYPE_OTP
                ? str_pad((string) random_int(0, (10 ** self::OTP_LENGTH) - 1), self::OTP_LENGTH, '0', STR_PAD_LEFT)
                : self::QR_PREFIX . strtoupper(Str::random(16));

            if (! Order::query()->where('pickup_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Gagal menghasilkan kode serah terima unik setelah beberapa percobaan.');
    }

    /**
     * Mengirim notifikasi serah terima selesai kepada pembeli tanpa menggagalkan transaksi utama.
     */
    protected function sendCompletionNotification(Order $order): void
    {
        try {
            Notification::create([
                'user_id'  => $order->user_id,
                'batch_id' => $order->items->first()?->batch_id,
                'type'     => 'order_completed_' . $order->id,
                'title'    => 'Pesanan Selesai Diambil',
                'body'     => sprintf(
                    'Pesanan %s di %s telah selesai diserahkan pada %s WIB.',
                    $order->formattedOrderNumber(),
                    $order->merchant?->store_name ?? 'toko mitra',
                    $order->completed_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '-'
                ),
                'is_read'  => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning("PBI-10: Gagal mengirim notifikasi penyelesaian untuk pesanan #{$order->id}: " . $e->getMessage());
        }
    }
}

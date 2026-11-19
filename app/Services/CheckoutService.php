<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service pembatalan otomatis pesanan timeout (PBI-11 / SKF-11 & UC-11).
 * Mengacu pada Class Diagram Bab IV (CheckoutService):
 *   - cancelExpiredOrders(): int
 *   - cancelOrder(Order, reason): bool
 */
class CheckoutService
{
    /**
     * Batas waktu standar pembayaran (15 menit sesuai proposal dan mockup).
     */
    public const DEFAULT_TIMEOUT_MINUTES = 15;

    public function __construct(
        protected DiscountEngine $discountEngine
    ) {}

    /**
     * Membatalkan seluruh pesanan yang melewati batas waktu pembayaran (SKF-11 & UC-11).
     * Dijalankan berkali-kali oleh scheduler cron job atau dipanggil langsung saat verifikasi.
     *
     * Kriteria penerimaan (PBI-11):
     *   1. Order pending_payment yang melewati expires_at diubah statusnya menjadi 'cancelled'.
     *   2. Seluruh stok yang sempat direservasi dikembalikan ke batch dan tampil kembali di katalog.
     *   3. Order yang sudah 'paid' atau 'completed' tidak ikut dibatalkan.
     *   4. Pembeli menerima notifikasi dan alasan pembatalan tercatat.
     *
     * @param Carbon|null $now Waktu acuan (default: Asia/Jakarta now)
     * @return int Jumlah pesanan yang berhasil dibatalkan
     */
    public function cancelExpiredOrders(?Carbon $now = null): int
    {
        $now = $now ?? Carbon::now('Asia/Jakarta');

        $expiredOrders = Order::query()
            ->expiredPendingPayment($now)
            ->with('items.batch')
            ->get();

        $cancelledCount = 0;

        foreach ($expiredOrders as $order) {
            $cancelled = $this->cancelOrder(
                $order,
                'Batas waktu pembayaran habis (Auto-cancel timeout)'
            );

            if ($cancelled) {
                $cancelledCount++;
            }
        }

        if ($cancelledCount > 0) {
            $this->discountEngine->flushCatalogCache();
        }

        return $cancelledCount;
    }

    /**
     * Membatalkan satu pesanan secara atomik dengan row lock (SKNF-04) dan mengembalikan stok.
     *
     * @param Order $order
     * @param string $reason Alasan pembatalan
     * @return bool True jika berhasil dibatalkan, false jika order bukan pending_payment
     */
    public function cancelOrder(Order $order, string $reason = 'Batas waktu pembayaran habis (Auto-cancel timeout)'): bool
    {
        return DB::transaction(function () use ($order, $reason) {
            // Pessimistic locking pada baris pesanan (SKNF-04)
            /** @var Order|null $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedOrder || $lockedOrder->status !== Order::STATUS_PENDING_PAYMENT) {
                return false;
            }

            // Perbarui status pesanan menjadi dibatalkan
            $lockedOrder->update([
                'status'              => Order::STATUS_CANCELLED,
                'cancellation_reason' => $reason,
                'note'                => $lockedOrder->note
                    ? $lockedOrder->note . " [Dibatalkan: {$reason}]"
                    : $reason,
            ]);

            // Kembalikan kuota stok ke masing-masing batch yang sempat direservasi
            $lockedOrder->loadMissing('items');

            foreach ($lockedOrder->items as $item) {
                $batch = Batch::query()
                    ->where('id', $item->batch_id)
                    ->lockForUpdate()
                    ->first();

                if ($batch) {
                    $batch->qty_available = (float) $batch->qty_available + (float) $item->qty;
                    $batch->save();

                    // Evaluasi ulang status batch melalui DiscountEngine:
                    // Jika batch sebelumnya berstatus 'sold' (karena qty 0),
                    // ini mengembalikannya ke 'clearance' atau status masa simpan yang sesuai.
                    // Jika sudah expired, zero-tolerance PBI-06 tetap berlaku.
                    $this->discountEngine->evaluateBatch($batch);
                }
            }

            // Kirim notifikasi pembatalan kepada pembeli
            $this->sendCancellationNotification($lockedOrder, $reason);

            Log::info("PBI-11: Pesanan #{$lockedOrder->id} dibatalkan otomatis karena timeout. Alasan: {$reason}. Stok berhasil dikembalikan.");

            return true;
        });
    }

    /**
     * Periksa apakah suatu pesanan pending_payment sudah kedaluwarsa.
     */
    public function isOrderExpired(Order $order, ?Carbon $now = null): bool
    {
        return $order->isExpired($now);
    }

    /**
     * Kirim notifikasi pembatalan pesanan kepada akun pembeli.
     */
    protected function sendCancellationNotification(Order $order, string $reason): void
    {
        try {
            Notification::create([
                'user_id'  => $order->user_id,
                'batch_id' => $order->items->first()?->batch_id,
                'type'     => 'order_cancelled_' . $order->id,
                'title'    => 'Pesanan Dibatalkan Otomatis',
                'body'     => sprintf(
                    'Pesanan %s telah dibatalkan otomatis oleh sistem. Alasan: %s. Stok produk telah dikembalikan ke katalog.',
                    $order->formattedOrderNumber(),
                    $reason
                ),
                'is_read'  => false,
            ]);
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi pembatalan jika notifikasi gagal
            Log::warning("PBI-11: Gagal mengirim notifikasi pembatalan untuk pesanan #{$order->id}: " . $e->getMessage());
        }
    }
}

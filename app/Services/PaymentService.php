<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Service integrasi payment gateway dan verifikasi webhook server-to-server (PBI-09 / SKF-09 & SKT-04).
 *
 * Kriteria Penerimaan:
 * 1. Menghasilkan instruksi pembayaran QRIS / E-Wallet / Virtual Account.
 * 2. Menyimpan referensi transaksi gateway pada tabel payments.
 * 3. Status order menjadi 'paid' HANYA setelah webhook server-to-server terverifikasi tanda tangannya (signature).
 * 4. Webhook dengan tanda tangan tidak valid atau status tidak dikenal diabaikan dan dicatat pada audit log.
 * 5. Webhook duplikat ditangani secara idempoten tanpa menggandakan pembayaran.
 * 6. Menerbitkan kode serah terima unik (pickup_code) saat pembayaran sukses via HandoverService (PBI-10).
 */
class PaymentService
{
    public const METHODS = ['qris', 'ewallet', 'bank'];

    public function __construct(
        protected CheckoutService $checkoutService,
        protected HandoverService $handoverService
    ) {}

    /**
     * Membuat atau mengambil instruksi pembayaran untuk pesanan (PBI-09).
     *
     * @throws \RuntimeException
     */
    public function createPaymentInstruction(Order $order, string $method = 'qris'): array
    {
        $method = in_array($method, self::METHODS, true) ? $method : 'qris';

        if ($order->isExpired()) {
            $this->checkoutService->cancelOrder($order, 'Batas waktu pembayaran habis saat membuka instruksi');
            throw new \RuntimeException('Pesanan ini telah kedaluwarsa dan otomatis dibatalkan.');
        }

        if (! $order->isPendingPayment() && ! $order->isPaid()) {
            throw new \RuntimeException('Pesanan ini tidak berada dalam status menunggu pembayaran.');
        }

        $payment = DB::transaction(function () use ($order, $method) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isPendingPayment() && ! $lockedOrder->isPaid()) {
                throw new \RuntimeException('Pesanan ini tidak berada dalam status menunggu pembayaran.');
            }

            /** @var Payment|null $existing */
            $existing = Payment::query()
                ->where('order_id', $lockedOrder->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return $existing;
            }

            return Payment::create([
                'order_id'    => $lockedOrder->id,
                'gateway_ref' => $this->gatewayOrderId($lockedOrder),
                'method'      => $method,
                'status'      => Payment::STATUS_PENDING,
            ]);
        });

        $grossAmount = (int) round($order->totalAmount());

        return [
            'payment'      => $payment,
            'order'        => $order,
            'method'       => $method,
            'gross_amount' => $grossAmount,
            'redirect_url' => $order->isPendingPayment() ? $this->snapRedirectUrl($order, $grossAmount) : null,
            'expires_at'   => $order->expires_at,
        ];
    }

    /**
     * Nomor transaksi di Midtrans. Stempel waktu mencegah bentrok dengan pesanan
     * bernomor sama dari instalasi lain yang memakai akun sandbox yang sama.
     */
    public function gatewayOrderId(Order $order): string
    {
        return ltrim($order->formattedOrderNumber(), '#') . '-' . $order->created_at->timestamp;
    }

    /**
     * Menanyakan status transaksi ke Midtrans lalu memprosesnya seperti notifikasi webhook,
     * untuk kasus notifikasi belum atau tidak sampai.
     */
    public function syncStatus(Order $order): ?string
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return null;
        }

        try {
            $payload = Http::withBasicAuth($serverKey, '')->acceptJson()->timeout(10)
                ->get($this->gatewayUrl('api') . '/v2/' . $this->gatewayOrderId($order) . '/status')
                ->json();

            // Belum ada transaksi: jawabannya tidak bertanda tangan.
            if (empty($payload['signature_key'])) {
                return null;
            }

            return $this->handleWebhookNotification($payload)['status'];
        } catch (ConnectionException | \InvalidArgumentException | \RuntimeException $e) {
            Log::warning("PBI-09: Cek status order #{$order->id} gagal: " . $e->getMessage());

            return null;
        }
    }

    protected function gatewayUrl(string $host): string
    {
        $sandbox = config('services.midtrans.is_production') ? '' : '.sandbox';

        return "https://{$host}{$sandbox}.midtrans.com";
    }

    /**
     * Alamat halaman bayar Midtrans Snap; null bila server key kosong atau gateway gagal.
     */
    protected function snapRedirectUrl(Order $order, int $grossAmount): ?string
    {
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            return null;
        }

        $reference = $this->gatewayOrderId($order);

        if ($url = Cache::get("snap:{$reference}")) {
            return $url;
        }

        try {
            $response = Http::withBasicAuth($serverKey, '')->acceptJson()->timeout(10)
                ->post($this->gatewayUrl('app') . '/snap/v1/transactions', [
                    'transaction_details' => ['order_id' => $reference, 'gross_amount' => $grossAmount],
                    'expiry' => ['unit' => 'minutes', 'duration' => max(1, intdiv($order->remainingSeconds(), 60))],
                    'callbacks' => ['finish' => route('orders.show', $order)],
                ]);
        } catch (ConnectionException $e) {
            Log::warning("PBI-09: Midtrans tidak terjangkau untuk order #{$order->id}: " . $e->getMessage());

            return null;
        }

        if (! $url = $response->json('redirect_url')) {
            Log::warning("PBI-09: Midtrans menolak transaksi order #{$order->id}.", [
                'http_status' => $response->status(),
                'errors' => $response->json('error_messages'),
            ]);

            return null;
        }

        Cache::put("snap:{$reference}", $url, $order->expires_at ?? now()->addMinutes(15));

        return $url;
    }

    /**
     * Menghasilkan tanda tangan SHA-512 standar Midtrans.
     * Formula: SHA512(order_id + status_code + gross_amount + server_key)
     */
    public function generateSignature(string $orderId, string $statusCode, string $grossAmount, ?string $serverKey = null): string
    {
        $serverKey = $serverKey ?? (string) config('services.midtrans.server_key');

        return hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
    }

    /**
     * Memvalidasi tanda tangan webhook server-to-server (SKF-09).
     */
    public function verifyWebhookSignature(array $payload, ?string $serverKey = null): bool
    {
        // Midtrans dapat menandatangani dengan Signature Secret Key yang terpisah dari server key.
        $serverKey = $serverKey ?? (string) (config('services.midtrans.signature_key') ?: config('services.midtrans.server_key'));

        // Tanpa server key, tanda tangan bisa dibuat siapa saja: tolak semua webhook.
        if ($serverKey === '') {
            Log::error('PBI-09: MIDTRANS_SERVER_KEY belum diisi, webhook ditolak.');

            return false;
        }

        if (
            empty($payload['signature_key']) ||
            empty($payload['order_id']) ||
            empty($payload['status_code']) ||
            ! isset($payload['gross_amount'])
        ) {
            Log::warning('PBI-09: Parameter tanda tangan webhook tidak lengkap.', [
                'fields' => array_keys($payload),
            ]);

            return false;
        }

        $expectedSignature = $this->generateSignature(
            (string) $payload['order_id'],
            (string) $payload['status_code'],
            (string) $payload['gross_amount'],
            $serverKey
        );

        $isValid = hash_equals($expectedSignature, (string) $payload['signature_key']);

        if (! $isValid) {
            Log::warning('PBI-09: Tanda tangan webhook TIDAK VALID.', ['order_id' => $payload['order_id']]);
        }

        return $isValid;
    }

    /**
     * Menangani notifikasi webhook dari payment gateway secara aman dan idempoten (SKF-09).
     *
     * @throws \InvalidArgumentException|\RuntimeException
     */
    public function handleWebhookNotification(array $payload): array
    {
        // 1. Verifikasi tanda tangan server-to-server (SKF-09)
        if (! $this->verifyWebhookSignature($payload)) {
            Log::warning('PBI-09: Webhook ditolak karena tanda tangan tidak valid.');
            throw new \InvalidArgumentException('Tanda tangan webhook payment gateway tidak valid.');
        }

        // 2. Pencarian data pesanan
        $rawOrderId = (string) $payload['order_id'];
        $order = $this->resolveOrder($rawOrderId);

        if (! $order) {
            Log::error('PBI-09: Pesanan tidak ditemukan untuk webhook.', ['order_id' => $rawOrderId]);
            throw new \RuntimeException("Pesanan tidak ditemukan untuk referensi '{$rawOrderId}'.");
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus = $payload['fraud_status'] ?? 'accept';
        $transactionId = (string) ($payload['transaction_id'] ?? $rawOrderId);
        $paymentType = (string) ($payload['payment_type'] ?? ($payload['method'] ?? 'qris'));
        $isSuccessfulPayment = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

        // 3. Cek nominal untuk webhook yang tidak dibatalkan sebelum transaksi, atau untuk settlement pada order batal.
        if (($order->isPendingPayment() || ($order->isCancelled() && $isSuccessfulPayment))
            && (int) round((float) $payload['gross_amount']) !== (int) round($order->totalAmount())) {
            Log::warning("PBI-09: gross_amount webhook tidak sama dengan total order #{$order->id}. Diabaikan.");
            throw new \InvalidArgumentException('Nominal pembayaran tidak sama dengan total pesanan.');
        }

        // 4. Pesanan yang sudah batal namun menerima pembayaran sukses tetap harus mencatat uang pembeli & notifikasi refund.
        if (! $order->isPendingPayment()) {
            if ($order->isCancelled() && $isSuccessfulPayment) {
                return $this->recordLateSettlementForCancelledOrder($order, $transactionId, $paymentType);
            }

            return $this->nonPendingWebhookResponse($order);
        }

        // 5. Evaluasi status transaksi dari gateway (seluruh mutasi status dibungkus DB::transaction + lockForUpdate)
        if ($isSuccessfulPayment) {
            return $this->markOrderPaid($order, $transactionId, $paymentType, allowCancelledRefund: true);
        }

        if ($transactionStatus === 'pending') {
            return $this->markPaymentPending($order, $transactionId, $paymentType);
        }

        if (in_array($transactionStatus, ['expire', 'cancel', 'deny'], true)) {
            return $this->cancelOrderFromWebhook($order, $transactionStatus, $transactionId, $paymentType);
        }

        // Status tidak dikenali diabaikan dan dicatat pada audit log
        Log::warning("PBI-09: Webhook status tidak dikenali '{$transactionStatus}' untuk order #{$order->id}. Diabaikan.");

        return [
            'status'  => 'unrecognized',
            'message' => "Status transaksi '{$transactionStatus}' tidak dikenali, diabaikan.",
            'order'   => $order,
        ];
    }

    /**
     * Simulasi pembayaran sukses untuk mode sandbox (demo tanpa gateway asli).
     * Pemanggil wajib memastikan mode bukan produksi.
     */
    public function simulateSettlement(Order $order, string $method = 'qris'): array
    {
        $method = in_array($method, self::METHODS, true) ? $method : 'qris';

        return $this->markOrderPaid($order, 'SIM-' . strtoupper(Str::random(8)), $method);
    }

    /**
     * Mencari pesanan berdasarkan numeric ID, nomor pesanan (#PK-...), atau gateway_ref.
     */
    protected function resolveOrder(string $rawOrderId): ?Order
    {
        if (is_numeric($rawOrderId)) {
            return Order::find((int) $rawOrderId);
        }

        if (preg_match('/#?PK-\d+-(\d+)(-\d+)?/', $rawOrderId, $matches)) {
            $order = Order::find((int) $matches[1]);
            if ($order && (empty($matches[2]) || $rawOrderId === $this->gatewayOrderId($order))) {
                return $order;
            }
        }

        return Payment::where('gateway_ref', $rawOrderId)->first()?->order;
    }

    /**
     * Respons idempoten ketika pesanan tidak lagi berstatus pending_payment
     * (paid, completed, cancelled, disputed, atau status final lainnya).
     */
    protected function nonPendingWebhookResponse(Order $order): array
    {
        if ($order->isPaid() || $order->isCompleted()) {
            Log::info("PBI-09: Webhook duplikat diterima untuk order #{$order->id} (status: {$order->status}). Diabaikan secara idempoten.");

            return [
                'status'  => 'already_processed',
                'message' => 'Pesanan sudah berstatus lunas sebelumnya.',
                'order'   => $order,
            ];
        }

        if ($order->isCancelled()) {
            Log::warning("PBI-09: Webhook diterima untuk order #{$order->id} yang sudah dibatalkan. Diabaikan.");

            return [
                'status'  => 'already_cancelled',
                'message' => 'Pesanan sudah dibatalkan sebelumnya.',
                'order'   => $order,
            ];
        }

        Log::warning("PBI-09: Webhook diabaikan karena order #{$order->id} berstatus '{$order->status}', bukan pending_payment.");

        return [
            'status'  => 'already_processed',
            'message' => 'Pesanan tidak berada dalam status menunggu pembayaran.',
            'order'   => $order,
        ];
    }

    /**
     * Memperbarui atau membuat satu rekam Payment secara aman di dalam transaksi yang sudah mengunci Order.
     */
    protected function upsertLockedPayment(Order $lockedOrder, array $attributes): Payment
    {
        /** @var Payment|null $payment */
        $payment = Payment::query()
            ->where('order_id', $lockedOrder->id)
            ->lockForUpdate()
            ->first();

        if ($payment) {
            $payment->update($attributes);

            return $payment->fresh();
        }

        return Payment::create(array_merge(
            ['order_id' => $lockedOrder->id],
            $attributes
        ));
    }

    /**
     * Mencatat status pending dari webhook secara atomik dengan lockForUpdate pada Order & Payment.
     */
    protected function markPaymentPending(Order $order, string $transactionId, string $paymentType): array
    {
        return DB::transaction(function () use ($order, $transactionId, $paymentType) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isPendingPayment()) {
                return $this->nonPendingWebhookResponse($lockedOrder);
            }

            $payment = $this->upsertLockedPayment($lockedOrder, [
                'gateway_ref' => $transactionId,
                'method'      => $paymentType,
                'status'      => Payment::STATUS_PENDING,
            ]);

            Log::info("PBI-09: Status pembayaran order #{$lockedOrder->id} masih pending.");

            return [
                'status'  => 'pending',
                'message' => 'Menunggu penyelesaian pembayaran oleh pembeli.',
                'order'   => $lockedOrder,
                'payment' => $payment,
            ];
        });
    }

    /**
     * Membatalkan pesanan dan memperbarui status Payment secara atomik agar order & payment tetap sinkron.
     */
    protected function cancelOrderFromWebhook(Order $order, string $transactionStatus, string $transactionId, string $paymentType): array
    {
        return DB::transaction(function () use ($order, $transactionStatus, $transactionId, $paymentType) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isPendingPayment()) {
                return $this->nonPendingWebhookResponse($lockedOrder);
            }

            $reason = match ($transactionStatus) {
                'expire' => 'Pembayaran kedaluwarsa dari payment gateway',
                'deny'   => 'Pembayaran ditolak oleh penyedia transaksi payment gateway',
                default  => 'Pembayaran dibatalkan pada payment gateway',
            };

            // Batalkan order terlebih dahulu; hanya sinkronkan payment bila order benar-benar terbatalkan.
            if (! $this->checkoutService->cancelOrder($lockedOrder, $reason)) {
                return $this->nonPendingWebhookResponse($lockedOrder->fresh());
            }

            $paymentStatus = match ($transactionStatus) {
                'expire' => Payment::STATUS_EXPIRE,
                default  => Payment::STATUS_DENY,
            };

            $payment = $this->upsertLockedPayment($lockedOrder, [
                'gateway_ref' => $transactionId,
                'method'      => $paymentType,
                'status'      => $paymentStatus,
            ]);

            Log::info("PBI-09: Order #{$lockedOrder->id} dibatalkan karena payment gateway memberi status '{$transactionStatus}'.");

            return [
                'status'  => $transactionStatus,
                'message' => "Pembayaran {$transactionStatus}, pesanan telah dibatalkan.",
                'order'   => $lockedOrder->fresh(),
                'payment' => $payment,
            ];
        });
    }

    /**
     * Mengubah status pesanan menjadi paid secara atomik, menerbitkan kode serah terima PBI-10,
     * memperbarui rekam Payment, dan mengirim notifikasi ke pembeli.
     */
    protected function markOrderPaid(Order $order, string $transactionId, string $paymentType, bool $allowCancelledRefund = false): array
    {
        return DB::transaction(function () use ($order, $transactionId, $paymentType, $allowCancelledRefund) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedOrder->isCancelled() && $allowCancelledRefund) {
                return $this->handleLockedCancelledOrderSettlement($lockedOrder, $transactionId, $paymentType);
            }

            if (! $lockedOrder->isPendingPayment()) {
                return $this->nonPendingWebhookResponse($lockedOrder);
            }

            // Perbarui status pesanan menjadi PAID
            $lockedOrder->update([
                'status' => Order::STATUS_PAID,
            ]);

            // Terbitkan kode serah terima unik melalui HandoverService (PBI-10)
            $lockedOrder = $this->handoverService->issuePickupCode($lockedOrder, Order::CODE_TYPE_QR);

            // Simpan rekam pembayaran pada tabel payments di dalam transaksi yang sama
            $payment = $this->upsertLockedPayment($lockedOrder, [
                'gateway_ref' => $transactionId,
                'method'      => $paymentType,
                'status'      => Payment::STATUS_SETTLEMENT,
                'paid_at'     => Carbon::now('Asia/Jakarta'),
            ]);

            // Kirim notifikasi konfirmasi pembayaran kepada pembeli
            $this->sendPaymentSuccessNotification($lockedOrder);

            Log::info("PBI-09: Pembayaran sukses terverifikasi untuk order #{$lockedOrder->id} via webhook.");

            return [
                'status'  => 'paid',
                'message' => 'Pembayaran berhasil diverifikasi dan pesanan berstatus paid.',
                'order'   => $lockedOrder,
                'payment' => $payment,
            ];
        });
    }

    /**
     * Mencatat pembayaran yang telanjur masuk setelah pesanan berstatus cancelled
     * agar dana pembeli tetap tercatat di payments dan memicu notifikasi refund.
     */
    protected function recordLateSettlementForCancelledOrder(Order $order, string $transactionId, string $paymentType): array
    {
        return DB::transaction(function () use ($order, $transactionId, $paymentType) {
            /** @var Order $lockedOrder */
            $lockedOrder = Order::query()
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedOrder->isCancelled()) {
                return $this->nonPendingWebhookResponse($lockedOrder);
            }

            return $this->handleLockedCancelledOrderSettlement($lockedOrder, $transactionId, $paymentType);
        });
    }

    /**
     * Menangani pencatatan dana dan notifikasi refund secara idempoten di dalam transaksi yang mengunci Order.
     */
    protected function handleLockedCancelledOrderSettlement(Order $lockedOrder, string $transactionId, string $paymentType): array
    {
        /** @var Payment|null $existingPayment */
        $existingPayment = Payment::query()
            ->where('order_id', $lockedOrder->id)
            ->lockForUpdate()
            ->first();

        if (
            $existingPayment
            && $existingPayment->status === Payment::STATUS_SETTLEMENT
            && $existingPayment->gateway_ref === $transactionId
        ) {
            Log::info("PBI-09: Webhook refund/late-settlement duplikat diterima untuk order batal #{$lockedOrder->id}. Diabaikan secara idempoten.");

            return [
                'status'  => 'already_cancelled',
                'message' => 'Pesanan sudah dibatalkan dan pembayaran refund sudah tercatat sebelumnya.',
                'order'   => $lockedOrder,
                'payment' => $existingPayment,
            ];
        }

        $payment = $this->upsertLockedPayment($lockedOrder, [
            'gateway_ref' => $transactionId,
            'method'      => $paymentType,
            'status'      => Payment::STATUS_SETTLEMENT,
            'paid_at'     => Carbon::now('Asia/Jakarta'),
        ]);

        $this->sendLatePaymentRefundNotification($lockedOrder, $transactionId);

        Log::warning("PBI-09: Pembayaran masuk untuk order #{$lockedOrder->id} yang sudah dibatalkan. Dana tercatat untuk proses refund.", [
            'gateway_ref' => $transactionId,
        ]);

        return [
            'status'  => 'already_cancelled',
            'message' => 'Pesanan sudah dibatalkan sebelumnya; pembayaran dicatat untuk proses refund.',
            'order'   => $lockedOrder,
            'payment' => $payment,
        ];
    }

    /**
     * Mengirim notifikasi refund ke pembeli dan admin secara idempoten ketika dana masuk pada order yang sudah batal.
     */
    protected function sendLatePaymentRefundNotification(Order $order, string $transactionId): void
    {
        try {
            $batchId = $order->items->first()?->batch_id;
            $type = 'payment_refund_' . $order->id;
            $amountText = 'Rp' . number_format((int) round($order->totalAmount()), 0, ',', '.');

            Notification::firstOrCreate(
                [
                    'user_id'  => $order->user_id,
                    'batch_id' => $batchId,
                    'type'     => $type,
                ],
                [
                    'title'   => 'Pembayaran Diterima Setelah Pesanan Batal (Perlu Refund)',
                    'body'    => sprintf(
                        'Pembayaran sebesar %s (Ref: %s) untuk pesanan %s diterima setelah pesanan dibatalkan. Dana Anda tercatat untuk proses pengembalian (refund).',
                        $amountText,
                        $transactionId,
                        $order->formattedOrderNumber()
                    ),
                    'is_read' => false,
                ]
            );

            $adminIds = User::where('role', User::ROLE_ADMIN)->pluck('id');
            foreach ($adminIds as $adminId) {
                if ((int) $adminId === (int) $order->user_id) {
                    continue;
                }

                Notification::firstOrCreate(
                    [
                        'user_id'  => $adminId,
                        'batch_id' => $batchId,
                        'type'     => $type,
                    ],
                    [
                        'title'   => 'Perlu Refund Pembayaran Order Batal',
                        'body'    => sprintf(
                            'Order batal %s menerima pembayaran %s (Ref: %s). Harap tindak lanjuti proses refund ke pembeli.',
                            $order->formattedOrderNumber(),
                            $amountText,
                            $transactionId
                        ),
                        'is_read' => false,
                    ]
                );
            }
        } catch (\Throwable $e) {
            Log::warning("PBI-09: Gagal mengirim notifikasi refund untuk pesanan #{$order->id}: " . $e->getMessage());
        }
    }

    /**
     * Mengirim notifikasi pembayaran sukses ke pembeli.
     */
    protected function sendPaymentSuccessNotification(Order $order): void
    {
        try {
            Notification::create([
                'user_id'  => $order->user_id,
                'batch_id' => $order->items->first()?->batch_id,
                'type'     => 'payment_success_' . $order->id,
                'title'    => 'Pembayaran Berhasil Terverifikasi',
                'body'     => sprintf(
                    'Pembayaran pesanan %s lunas. Tunjukkan kode serah terima (%s) ke staf toko saat mengambil pesanan.',
                    $order->formattedOrderNumber(),
                    $order->pickup_code
                ),
                'is_read'  => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning("PBI-09: Gagal mengirim notifikasi pembayaran sukses untuk pesanan #{$order->id}: " . $e->getMessage());
        }
    }
}

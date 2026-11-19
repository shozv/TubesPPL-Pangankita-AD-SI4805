<?php

namespace App\Services;

use App\Models\Batch;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service pusat transaksi pemesanan, reservasi stok, dan pembatalan otomatis (SKF-08, SKF-11).
 * Mengacu pada Class Diagram Bab IV (CheckoutService):
 *   - cancelExpiredOrders(): int / void
 *   - processCheckout(cartId): Order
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

    /**
     * Implementasi Class Diagram Bab IV: processCheckout(cartId): Order.
     * Mengunci stok batch, mengurangi qty_available (reservasi), membuat order pending_payment
     * dengan batas waktu expires_at 15 menit.
     *
     * @param int|Cart $cart Keranjang belanja
     * @param array $options Opsi tambahan (pickup_method, shipping_fee, service_fee, note)
     * @return Order
     * @throws \InvalidArgumentException|\RuntimeException
     */
    public function processCheckout(int|Cart $cart, array $options = []): Order
    {
        $cartModel = is_int($cart) ? Cart::with('items.batch.product')->findOrFail($cart) : $cart;
        $cartModel->loadMissing('items.batch.product');

        if ($cartModel->items->isEmpty()) {
            throw new \InvalidArgumentException('Keranjang belanja kosong.');
        }

        return DB::transaction(function () use ($cartModel, $options) {
            $merchantId = null;

            // Validasi kepemilikan dan ketersediaan stok tiap item dengan lockForUpdate
            foreach ($cartModel->items as $cartItem) {
                $batch = Batch::query()
                    ->where('id', $cartItem->batch_id)
                    ->lockForUpdate()
                    ->first();

                if (! $batch) {
                    throw new \RuntimeException('Batch produk tidak ditemukan.');
                }

                if ($batch->isExpired() || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date)) {
                    throw new \RuntimeException("Produk {$batch->product->name} (Lot: {$batch->lot_number}) telah kedaluwarsa.");
                }

                if ((float) $batch->qty_available < (float) $cartItem->qty) {
                    throw new \RuntimeException("Stok untuk {$batch->product->name} tidak mencukupi (tersisa {$batch->qty_available}).");
                }

                $itemMerchantId = $batch->product->merchant_id;
                if ($merchantId === null) {
                    $merchantId = $itemMerchantId;
                } elseif ($merchantId !== $itemMerchantId) {
                    throw new \InvalidArgumentException('Checkout harus berasal dari merchant yang sama.');
                }
            }

            $timeoutMinutes = $options['timeout_minutes'] ?? self::DEFAULT_TIMEOUT_MINUTES;
            $expiresAt = Carbon::now('Asia/Jakarta')->addMinutes($timeoutMinutes);

            // Buat pesanan baru
            $order = Order::create([
                'user_id'       => $cartModel->user_id,
                'merchant_id'   => $merchantId,
                'status'        => Order::STATUS_PENDING_PAYMENT,
                'pickup_method' => $options['pickup_method'] ?? 'pickup',
                'shipping_fee'  => $options['shipping_fee'] ?? 0,
                'service_fee'   => $options['service_fee'] ?? 0,
                'pickup_code'   => $options['pickup_code'] ?? null,
                'code_type'     => $options['code_type'] ?? 'qr',
                'note'          => $options['note'] ?? null,
                'expires_at'    => $expiresAt,
            ]);

            // Pindahkan tiap item ke order_items & kurangi stok batch (reservasi)
            foreach ($cartModel->items as $cartItem) {
                $batch = Batch::query()->where('id', $cartItem->batch_id)->lockForUpdate()->first();

                $unitPrice = $batch->clearance_price ?: $batch->normal_price;

                OrderItem::create([
                    'order_id'   => $order->id,
                    'batch_id'   => $batch->id,
                    'qty'        => $cartItem->qty,
                    'unit_price' => $unitPrice,
                    'unit_cost'  => $batch->cost_price,
                ]);

                // Kurangi stok reservasi
                $batch->qty_available = max(0, (float) $batch->qty_available - (float) $cartItem->qty);
                $batch->save();

                // Evaluasi status batch (jika stok 0 menjadi sold)
                $this->discountEngine->evaluateBatch($batch);
            }

            // Kosongkan keranjang belanja
            $cartModel->items()->delete();

            // Flush cache katalog
            $this->discountEngine->flushCatalogCache();

            return $order->fresh(['items.batch.product', 'merchant', 'user']);
        });
    }
}

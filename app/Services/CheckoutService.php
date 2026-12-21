<?php

namespace App\Services;

use App\Exceptions\CheckoutException;
use App\Models\Batch;
use App\Models\Cart;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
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

    /**
     * Biaya layanan per pesanan. Keranjang dari dua toko menjadi dua pesanan, jadi dikenakan dua kali.
     */
    public const SERVICE_FEE = 1000;

    public function __construct(
        protected DiscountEngine $discountEngine
    ) {}

    /**
     * Memproses checkout keranjang belanja pembeli (PBI-08 / SKF-08 & SKNF-04).
     *
     * Kriteria penerimaan:
     * 1. Multi-Item & Pemisahan Dokumen Pesanan:
     *    Item dari merchant berbeda dipisah menjadi dokumen pesanan terpisah.
     * 2. Pessimistic Locking & Transaksi Atomik (SKNF-04):
     *    Menggunakan DB::transaction dan lockForUpdate() pada keranjang dan setiap baris batch
     *    (urut id) untuk mencegah checkout ganda, race condition, dan overselling.
     * 3. Validasi Zero-Tolerance & Ketersediaan Stok (SKNF-07):
     *    Jika ada produk yang kedaluwarsa atau stok tidak mencukupi, transaksi dibatalkan
     *    dan exception dilemparkan agar pembeli segera mengetahui masalahnya.
     * 4. Reservasi Kuota Stok:
     *    Mengurangi qty_available batch sesuai kuantitas yang dipesan. Jika sisa kuantitas 0,
     *    status batch diubah menjadi 'sold'.
     * 5. Pembuatan Dokumen Pesanan:
     *    Setiap pesanan dibuat dengan status 'pending_payment', pickup_method 'pickup',
     *    dan batas waktu pembayaran expires_at (15 menit).
     * 6. Snapshot Finansial:
     *    Menyimpan harga jual saat transaksi (unit_price) dan harga pokok (unit_cost)
     *    pada setiap baris order_items untuk audit finansial dan cost recovery (PBI-14).
     * 7. Pembersihan Keranjang Belanja:
     *    Menghapus seluruh item keranjang belanja pembeli setelah pesanan berhasil terbit.
     * 8. Pembersihan Cache:
     *    Menghapus cache katalog clearance agar perubahan stok segera tercermin di etalase.
     *
     * @param User $user Pembeli yang melakukan checkout
     * @param string|null $note Catatan opsional untuk penjual
     * @return Order[] Daftar pesanan yang berhasil dibuat
     * @throws CheckoutException Alasan penolakan yang boleh ditampilkan ke pembeli
     */
    public function processCheckout(User $user, ?string $note = null): array
    {
        return DB::transaction(function () use ($user, $note) {
            // Dikunci di dalam transaksi: request kedua dari klik ganda menunggu di sini, lalu mendapati keranjang kosong.
            $cart = Cart::where('user_id', $user->id)->lockForUpdate()->first();
            $items = $cart ? $cart->items()->with('batch.product')->get() : collect();

            if ($items->isEmpty()) {
                throw new CheckoutException('Keranjang belanja Anda masih kosong.');
            }

            // Semua batch dikunci sekaligus dalam urutan id agar dua checkout bersamaan tidak saling menunggu (deadlock, SKNF-04).
            $lockedBatches = Batch::query()
                ->whereIn('id', $items->pluck('batch_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // Kelompokkan item keranjang berdasarkan merchant pemilik produk (PBI-08)
            $itemsByMerchant = $items->groupBy(fn ($item) => $item->batch->product->merchant_id);

            $createdOrders = [];
            $now = Carbon::now('Asia/Jakarta');

            foreach ($itemsByMerchant as $merchantId => $cartItems) {
                // Buat dokumen pesanan terpisah untuk masing-masing merchant
                $order = Order::create([
                    'user_id'       => $user->id,
                    'merchant_id'   => $merchantId,
                    'status'        => Order::STATUS_PENDING_PAYMENT,
                    'pickup_method' => 'pickup',
                    'shipping_fee'  => 0,
                    'service_fee'   => self::SERVICE_FEE,
                    'pickup_code'   => null,
                    'code_type'     => 'qr',
                    'note'          => $note,
                    'expires_at'    => $now->copy()->addMinutes(self::DEFAULT_TIMEOUT_MINUTES),
                ]);

                foreach ($cartItems as $cartItem) {
                    $qtyToBuy = (float) $cartItem->qty;
                    if ($qtyToBuy <= 0) {
                        throw new CheckoutException('Jumlah pesanan untuk item tidak valid.');
                    }

                    /** @var Batch|null $batch */
                    $batch = $lockedBatches->get($cartItem->batch_id);

                    if (! $batch) {
                        throw new CheckoutException('Batch produk tidak ditemukan dalam sistem.');
                    }

                    // Validasi Zero-Tolerance Expired Delisting (SKNF-07)
                    if ($batch->isExpired() || Carbon::today('Asia/Jakarta')->gt($batch->expiry_date) || $batch->status === Batch::STATUS_EXPIRED) {
                        throw new CheckoutException("Produk '{$batch->product->name}' (Lot: {$batch->lot_number}) telah melampaui tanggal kedaluwarsa dan ditarik demi kepatuhan keamanan pangan (SKNF-07). Pesanan tidak dapat dilanjutkan.");
                    }

                    // Validasi kecukupan kuota stok (Pencegahan race condition & overselling)
                    if ((float) $batch->qty_available < $qtyToBuy) {
                        throw new CheckoutException("Stok untuk produk '{$batch->product->name}' tidak mencukupi (tersedia: {$batch->qty_available}, diminta: {$qtyToBuy}). Pesanan tidak dapat dilanjutkan.");
                    }

                    // Status bisa berubah setelah item masuk keranjang; aturannya sama dengan CartController::add.
                    if ($batch->status !== Batch::STATUS_CLEARANCE || empty($batch->clearance_price)) {
                        throw new CheckoutException("Produk '{$batch->product->name}' sedang tidak tersedia dalam program Pangan Clearance. Pesanan tidak dapat dilanjutkan.");
                    }

                    // Reservasi stok batch
                    $batch->qty_available = (float) $batch->qty_available - $qtyToBuy;
                    if ((float) $batch->qty_available <= 0) {
                        $batch->status = Batch::STATUS_SOLD;
                    }
                    $batch->save();

                    // Snapshot harga jual dan harga modal pada rincian pesanan
                    $effectivePrice = $batch->clearance_price ?? $batch->normal_price;
                    OrderItem::create([
                        'order_id'   => $order->id,
                        'batch_id'   => $batch->id,
                        'qty'        => $qtyToBuy,
                        'unit_price' => $effectivePrice,
                        'unit_cost'  => $batch->cost_price,
                    ]);
                }

                $createdOrders[] = $order;
            }

            // Kosongkan keranjang belanja setelah checkout berhasil
            $cart->items()->delete();

            // Refresh cache etalase clearance
            $this->discountEngine->flushCatalogCache();

            return $createdOrders;
        });
    }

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
                Order::REASON_AUTO_CANCEL_TIMEOUT,
                true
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
     * @param bool $isAutoCancel True jika dibatalkan otomatis karena timeout, false jika dibatalkan manual
     * @return bool True jika berhasil dibatalkan, false jika order bukan pending_payment
     */
    public function cancelOrder(
        Order $order,
        string $reason = Order::REASON_AUTO_CANCEL_TIMEOUT,
        bool $isAutoCancel = true
    ): bool {
        $cancelled = DB::transaction(function () use ($order, $reason, $isAutoCancel) {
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
            $this->sendCancellationNotification($lockedOrder, $reason, $isAutoCancel);

            if ($isAutoCancel) {
                Log::info("PBI-11: Pesanan #{$lockedOrder->id} dibatalkan otomatis karena timeout. Alasan: {$reason}. Stok berhasil dikembalikan.");
            } else {
                Log::info("PBI-11: Pesanan #{$lockedOrder->id} dibatalkan secara manual oleh pembeli. Alasan: {$reason}. Stok berhasil dikembalikan.");
            }

            return true;
        });

        if ($cancelled) {
            $this->discountEngine->flushCatalogCache();
        }

        return $cancelled;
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
    protected function sendCancellationNotification(Order $order, string $reason, bool $isAutoCancel = true): void
    {
        $title = $isAutoCancel
            ? 'Pesanan Dibatalkan Otomatis'
            : 'Pesanan Dibatalkan';

        $body = $isAutoCancel
            ? sprintf(
                'Pesanan %s telah dibatalkan otomatis oleh sistem. Alasan: %s. Stok produk telah dikembalikan ke katalog.',
                $order->formattedOrderNumber(),
                $reason
            )
            : sprintf(
                'Pesanan %s telah dibatalkan atas permintaan Anda. Alasan: %s. Stok produk telah dikembalikan ke katalog.',
                $order->formattedOrderNumber(),
                $reason
            );

        try {
            Notification::create([
                'user_id'  => $order->user_id,
                'batch_id' => $order->items->first()?->batch_id,
                'type'     => 'order_cancelled_' . $order->id,
                'title'    => $title,
                'body'     => $body,
                'is_read'  => false,
            ]);
        } catch (\Throwable $e) {
            // Jangan gagalkan transaksi pembatalan jika notifikasi gagal
            Log::warning("PBI-11: Gagal mengirim notifikasi pembatalan untuk pesanan #{$order->id}: " . $e->getMessage());
        }
    }
}

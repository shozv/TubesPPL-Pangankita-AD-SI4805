<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\CheckoutService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * PBI-11 & SKF-11 & UC-11 — Auto-Cancel Pesanan Timeout.
 *
 * Membatalkan pesanan yang belum diselesaikan pembayarannya dalam batas waktu
 * (misalnya 15–30 menit) dan mengembalikan kuota stok ke katalog clearance.
 *
 * Dijadwalkan oleh scheduler setiap menit (routes/console.php).
 * Jalankan manual:
 *   php artisan orders:cancel-expired
 *   php artisan orders:cancel-expired --dry-run
 */
class CancelExpiredOrdersCommand extends Command
{
    protected $signature = 'orders:cancel-expired
                            {--dry-run : Simulasi tanpa membatalkan pesanan atau mengubah database}';

    protected $description = 'PBI-11: Batalkan otomatis pesanan pending yang melewati batas waktu pembayaran dan kembalikan stok ke katalog';

    public function handle(CheckoutService $checkoutService): int
    {
        $isDryRun = $this->option('dry-run');
        $now = Carbon::now('Asia/Jakarta');

        $this->info('');
        $this->info('🌾 PanganKita — Auto-Cancel Timeout Pesanan (PBI-11 / SKF-11)');
        $this->info('   Waktu eksekusi : ' . $now->format('d M Y H:i:s') . ' WIB');

        if ($isDryRun) {
            $this->warn('   Mode         : DRY RUN — tidak ada perubahan yang disimpan ke database.');
        }

        $this->info('');

        $expiredOrders = Order::query()
            ->expiredPendingPayment($now)
            ->with(['items.batch.product', 'merchant', 'user'])
            ->get();

        if ($expiredOrders->isEmpty()) {
            $this->info('✨ Tidak ada pesanan pending yang melewati batas waktu pembayaran.');
            $this->info('');
            return Command::SUCCESS;
        }

        $rows = [];
        foreach ($expiredOrders as $order) {
            $itemsSummary = $order->items->map(function ($item) {
                return sprintf(
                    '%s (%s pcs)',
                    $item->batch?->product?->name ?? 'Produk',
                    rtrim(rtrim((string) $item->qty, '0'), '.')
                );
            })->implode(', ');

            $rows[] = [
                $order->formattedOrderNumber(),
                $order->user?->name ?? "User #{$order->user_id}",
                $order->merchant?->store_name ?? "Merchant #{$order->merchant_id}",
                $order->expires_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') ?? '-',
                $itemsSummary,
            ];
        }

        $this->table(
            ['ID Pesanan', 'Pembeli', 'Toko Merchant', 'Batas Waktu (WIB)', 'Item Dipulihkan'],
            $rows
        );

        if ($isDryRun) {
            $this->warn(sprintf('⚠  DRY RUN: Sebanyak %d pesanan di atas terdeteksi kedaluwarsa namun TIDAK dibatalkan.', $expiredOrders->count()));
            $this->info('');
            return Command::SUCCESS;
        }

        $this->line('⏳ Membatalkan pesanan kedaluwarsa dan mengembalikan kuota stok...');

        $cancelledCount = $checkoutService->cancelExpiredOrders($now);

        $this->info('');
        $this->info(sprintf('✅  Berhasil membatalkan %d pesanan. Stok batch telah dikembalikan ke katalog clearance.', $cancelledCount));
        $this->info('');

        return Command::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Batch;
use App\Services\DiscountEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * PBI-06 — Command Artisan Mandiri untuk Zero-Tolerance Auto-Delisting Batch Kedaluwarsa.
 *
 * Menandai semua batch dengan expiry_date < hari ini sebagai STATUS_EXPIRED,
 * mengosongkan clearance_price, dan membersihkan cache katalog.
 * Batch tetap tersimpan di database untuk keperluan audit dan laporan.
 */
class DelistExpiredBatchesCommand extends Command
{
    protected $signature = 'batches:delist-expired
                            {--dry-run : Tampilkan daftar batch yang akan didelist tanpa mengubah database}';

    protected $description = 'PBI-06: Auto-delist produk pangan yang telah melewati tanggal kedaluwarsa (Zero-Tolerance SKNF-07)';

    public function handle(DiscountEngine $engine): int
    {
        $today = Carbon::today('Asia/Jakarta');
        $isDryRun = (bool) $this->option('dry-run');

        $this->info('');
        $this->info('🛡️  PanganKita: Zero-Tolerance Auto-Delisting Produk Kedaluwarsa (PBI-06)');
        $this->line('   Tanggal acuan: ' . $today->format('d M Y') . ' (Asia/Jakarta)');

        // Ambil batch yang kedaluwarsa tapi belum berstatus expired atau masih ada clearance_price
        $expiredQuery = Batch::query()
            ->with('product.merchant')
            ->whereDate('expiry_date', '<', $today)
            ->whereNotIn('status', [Batch::STATUS_SOLD, Batch::STATUS_WASTED])
            ->where(function ($q) {
                $q->where('status', '!=', Batch::STATUS_EXPIRED)
                  ->orWhereNotNull('clearance_price');
            });

        $count = $expiredQuery->count();

        if ($count === 0) {
            $this->info('✨ Tidak ada batch kedaluwarsa yang belum didelist. Semua aman!');
            $this->info('');
            return Command::SUCCESS;
        }

        $this->warn("⚠️  Ditemukan {$count} batch yang telah melewati masa kedaluwarsa.");

        if ($isDryRun) {
            $rows = $expiredQuery->limit(20)->get()->map(fn (Batch $b) => [
                $b->id,
                $b->product->name ?? '-',
                $b->lot_number,
                $b->expiry_date->format('d M Y'),
                $b->status,
                $b->clearance_price ? 'Rp' . number_format($b->clearance_price, 0, ',', '.') : '-',
            ]);

            $this->table(['ID', 'Produk', 'Lot', 'Kedaluwarsa', 'Status Lama', 'Harga Clearance Lama'], $rows);
            $this->comment('Mode --dry-run aktif: tidak ada perubahan yang disimpan ke database.');
            $this->info('');
            return Command::SUCCESS;
        }

        $delistedCount = 0;
        $expiredQuery->chunkById(100, function ($batches) use (&$delistedCount) {
            foreach ($batches as $batch) {
                $batch->update([
                    'status' => Batch::STATUS_EXPIRED,
                    'clearance_price' => null,
                ]);
                $delistedCount++;
            }
        });

        // Flush cache katalog publik
        $engine->flushCatalogCache();

        $this->info("✅ Sukses mendelist {$delistedCount} batch kedaluwarsa.");
        $this->info('   clearance_price telah dikosongkan dan produk ditarik dari katalog publik.');
        $this->info('   Data batch tetap tersimpan di database untuk audit dan riwayat.');
        $this->info('');

        return Command::SUCCESS;
    }
}


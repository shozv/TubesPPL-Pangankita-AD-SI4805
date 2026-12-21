<?php

namespace App\Console\Commands;

use App\Services\DiscountEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * PBI-05 & PBI-06 — Evaluasi harga clearance harian dan auto-delist batch kedaluwarsa.
 *
 * Dijadwalkan oleh scheduler setiap hari pukul 00:01 WIB (lihat routes/console.php).
 * Jalankan manual:
 *
 *   php artisan clearance:process
 *   php artisan clearance:process --dry-run   # simulasi tanpa tulis ke DB
 */
class ProcessClearanceBatchesCommand extends Command
{
    protected $signature = 'clearance:process
                            {--dry-run : Simulasi — tampilkan hitungan tanpa menyimpan ke database}
                            {--flush-only : Hanya bersihkan cache katalog clearance tanpa kalkulasi ulang}';

    protected $description = 'PBI-05 & PBI-06: Evaluasi harga clearance harian dan auto-delist batch kedaluwarsa (SKF-05 & SKNF-07)';

    public function handle(DiscountEngine $engine): int
    {
        if ($this->option('flush-only')) {
            $engine->flushCatalogCache();
            $this->info('✅ Cache katalog clearance berhasil dibersihkan.');
            return Command::SUCCESS;
        }

        $isDryRun = (bool) $this->option('dry-run');

        $this->info('');
        $this->info('🌾 PanganKita — Evaluasi Batch Clearance & Auto-Delisting');
        $this->info('   Waktu eksekusi : ' . Carbon::now('Asia/Jakarta')->format('d M Y H:i:s') . ' WIB');

        if ($isDryRun) {
            $this->warn('   Mode         : DRY RUN — tidak ada perubahan yang disimpan ke database.');
        }

        $this->info('');

        $this->line($isDryRun
            ? '⏳ Mensimulasikan evaluasi batch clearance & auto-delisting...'
            : '⏳ Memulai evaluasi batch clearance & auto-delisting...');

        $stats = $engine->processAllBatches($isDryRun);

        $this->info('');
        $this->table(
            ['Kategori Status', 'Jumlah Batch'],
            [
                ['✅  Masuk Pangan Clearance (Didiskon)',    $stats['discounted']],
                ['🗑  Auto-Delisted (Kedaluwarsa/Expired)', $stats['delisted']],
                ['🔄  Dikembalikan ke Harga Normal',        $stats['normalized']],
                ['⏭  Dilewati (Stok Kosong/Sold)',         $stats['skipped']],
            ]
        );

        $total = array_sum($stats);
        $this->info('');
        if ($isDryRun) {
            $this->warn("⚠  Mode dry-run aktif. Simulasi {$total} batch selesai tanpa mengubah database atau cache.");
        } else {
            $this->info("✅  Pembaruan selesai. Total {$total} batch diproses.");
            $this->info('   Cache katalog clearance telah di-flush.');
        }
        $this->info('');

        return Command::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Services\DiscountEngine;
use Illuminate\Console\Command;

class ProcessClearanceBatchesCommand extends Command
{
    /**
     * Nama dan signature perintah artisan.
     */
    protected $signature = 'clearance:process';

    /**
     * Deskripsi perintah.
     */
    protected $description = 'PBI-05 & PBI-06: Evaluasi harga clearance harian dan auto-delist batch kedaluwarsa';

    /**
     * Eksekusi perintah console.
     */
    public function handle(DiscountEngine $engine): int
    {
        $this->info('🌾 PanganKita: Memulai evaluasi batch clearance & auto-delisting...');

        $stats = $engine->processAllBatches();

        $this->table(
            ['Kategori Status', 'Jumlah Batch'],
            [
                ['Masuk Pangan Clearance (Didiskon)', $stats['discounted']],
                ['Auto-Delisted (Kedaluwarsa/Expired)', $stats['delisted']],
                ['Harga Normal (Di luar ambang)', $stats['normalized']],
                ['Dilewati (Stok Kosong)', $stats['skipped']],
            ]
        );

        $this->info('✅ Pembaruan batch clearance dan pembersihan produk kedaluwarsa selesai.');

        return Command::SUCCESS;
    }
}


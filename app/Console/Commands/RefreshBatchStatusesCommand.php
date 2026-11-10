<?php

namespace App\Console\Commands;

use App\Jobs\RefreshBatchStatuses;
use Illuminate\Console\Command;

/**
 * PBI-03 — dipanggil scheduler setiap hari pukul 00:05 WIB.
 *
 * Secara bawaan pekerjaan dilempar ke queue supaya tidak memperlambat request.
 * Pakai --sync kalau ingin dijalankan langsung (misal saat demo atau di server
 * yang belum punya worker queue).
 */
class RefreshBatchStatusesCommand extends Command
{
    protected $signature = 'batches:refresh-status {--sync : jalankan langsung tanpa queue}';

    protected $description = 'Hitung ulang status batch dan buat notifikasi H-7, H-3, H-1';

    public function handle(): int
    {
        if ($this->option('sync')) {
            RefreshBatchStatuses::dispatchSync();
            $this->info('Status batch disegarkan (sinkron).');

            return self::SUCCESS;
        }

        RefreshBatchStatuses::dispatch();
        $this->info('Pekerjaan penyegaran status batch masuk antrean.');

        return self::SUCCESS;
    }
}

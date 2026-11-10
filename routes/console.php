<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| PBI-05 & PBI-06 — Evaluasi Clearance & Auto-Delisting Pangan Kedaluwarsa
|--------------------------------------------------------------------------
| Dijalankan lebih awal (00:01) agar saat scheduler lain berjalan,
| status clearance sudah final dan tidak ditimpa.
|
| withoutOverlapping()     : mencegah dua instance berjalan bersamaan
| runInBackground()        : tidak memblokir proses scheduler lain
| emailOutputOnFailure()   : opsional, aktifkan jika ada mail config
*/
Schedule::command('clearance:process')
    ->dailyAt('00:01')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/clearance-process.log'));

/*
|--------------------------------------------------------------------------
| PBI-03 — Penyegaran Status Batch & Notifikasi H-7/H-3/H-1
|--------------------------------------------------------------------------
| Dijalankan 4 menit setelah clearance:process (00:05) agar status
| clearance yang baru ditetapkan tidak ditimpa oleh job ini.
| RefreshBatchStatuses sudah dilindungi agar tidak menimpa STATUS_CLEARANCE.
*/
Schedule::command('batches:refresh-status')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/batch-refresh.log'));

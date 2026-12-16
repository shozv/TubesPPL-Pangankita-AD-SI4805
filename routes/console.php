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
| Dijalankan setiap hari pukul 00:01 WIB.
| - PBI-05: Hitung diskon bertingkat & publikasi ke katalog clearance
| - PBI-06: Zero-tolerance delisting pangan kedaluwarsa (< hari ini)
|
| withoutOverlapping()     : mencegah race condition
| runInBackground()        : tidak memblokir antrean tugas lain
| appendOutputTo()         : mencatat log harian
*/
Schedule::command('clearance:process')
    ->dailyAt('00:01')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/clearance-process.log'));

/*
|--------------------------------------------------------------------------
| PBI-06 — Standalone Auto-Delisting Produk Kedaluwarsa (Cadangan / Audit)
|--------------------------------------------------------------------------
| Dijadwalkan opsional pukul 00:05 WIB atau dijalankan manual saat diperlukan.
*/
Schedule::command('batches:delist-expired')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/auto-delist.log'));

/*
|--------------------------------------------------------------------------
| PBI-11 — Auto-Cancel Timeout Pesanan (SKF-11 & UC-11)
|--------------------------------------------------------------------------
| Dijalankan setiap menit untuk membatalkan pesanan pending_payment yang telah
| melewati batas waktu pembayaran (15–30 menit) dan mengembalikan stok batch ke katalog.
|
| everyMinute()            : pemindaian berkala setiap menit
| withoutOverlapping()     : mencegah race condition
| runInBackground()        : tidak memblokir antrean tugas lain
| appendOutputTo()         : mencatat log aktivitas auto-cancel
*/
Schedule::command('orders:cancel-expired')
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/orders-cancel-expired.log'));

/*
|--------------------------------------------------------------------------
| PBI-03 — Penyegaran Status Batch & Notifikasi H-7/H-3/H-1
|--------------------------------------------------------------------------
| Dijalankan pukul 00:05 WIB, sesudah clearance:process (00:01). Job tidak
| menimpa status clearance yang sudah ditetapkan DiscountEngine.
*/
Schedule::command('batches:refresh-status')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->runInBackground()
    ->appendOutputTo(storage_path('logs/batch-refresh.log'));

<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// PBI-05 & PBI-06 — Evaluasi harga clearance dan auto-delisting pangan kedaluwarsa setiap hari pukul 00:01 WIB.
Schedule::command('clearance:process')
    ->dailyAt('00:01')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

// PBI-03 — penyegaran status batch dan notifikasi H-7/H-3/H-1 setiap hari.
Schedule::command('batches:refresh-status')
    ->dailyAt('00:05')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

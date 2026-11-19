<?php

use App\Http\Controllers\Admin\MerchantVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ClearanceCatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Merchant\DiscountRuleController;
use App\Http\Controllers\MerchantRegistrationController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect('/dashboard')
        : redirect('/login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

// PBI-13 — pendaftaran merchant (status awal pending).
Route::get('/daftar-merchant', [MerchantRegistrationController::class, 'create'])->name('merchant.register')->middleware('guest');
Route::post('/daftar-merchant', [MerchantRegistrationController::class, 'store'])->middleware('guest');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth');

// PBI-05 & PBI-06 — Katalog Publik Pangan Clearance & Zero-Tolerance Delisting
Route::get('/katalog-clearance', [ClearanceCatalogController::class, 'index'])->name('catalog.clearance');
Route::get('/katalog-clearance/{batch}', [ClearanceCatalogController::class, 'show'])->name('catalog.clearance.show');

// PBI-06 & PBI-08 — Tambah ke keranjang belanja dengan validasi zero-tolerance expired batch
Route::post('/keranjang/tambah/{batch}', [CartController::class, 'add'])->name('cart.add')->middleware('auth');

Route::prefix('merchant')->name('merchant.')->middleware(['auth', 'role:merchant', 'merchant.verified'])->group(function () {
    // PBI-04 — Konfigurasi aturan dynamic pricing bertingkat
    Route::resource('aturan-diskon', DiscountRuleController::class)
        ->names('discount-rules')
        ->except(['create', 'show', 'edit']);
});

// PBI-13 — Admin memverifikasi legalitas mitra toko.
Route::prefix('admin/verifikasi-merchant')->name('admin.merchants.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [MerchantVerificationController::class, 'index'])->name('index');
    Route::post('/{merchant}/setujui', [MerchantVerificationController::class, 'approve'])->name('approve');
    Route::post('/{merchant}/tolak', [MerchantVerificationController::class, 'reject'])->name('reject');
    Route::get('/{merchant}/dokumen/{type}', [MerchantVerificationController::class, 'document'])
        ->whereIn('type', ['legal', 'photo'])->name('document');
});

// PBI-03 — notifikasi peringatan kedaluwarsa (JSON; halaman tampilan menyusul).
Route::middleware('auth')->group(function () {
    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifikasi/{notification}/baca', [NotificationController::class, 'markRead'])->name('notifications.read');
});

// Rute penjaga peran untuk membuktikan middleware CheckRole bekerja.
Route::get('/area/merchant', fn () => 'Area merchant — middleware role bekerja.')
    ->middleware(['auth', 'role:merchant']);

Route::get('/area/admin', fn () => 'Area admin — middleware role bekerja.')
    ->middleware(['auth', 'role:admin']);

Route::get('/area/buyer', fn () => 'Area buyer — middleware role bekerja.')
    ->middleware(['auth', 'role:buyer']);

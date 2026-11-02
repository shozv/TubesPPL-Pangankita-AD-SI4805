<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Merchant\BatchController;
use App\Http\Controllers\Merchant\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect('/dashboard')
        : redirect('/login');
});

Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth');

Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth');

// PBI-01 — Pengelolaan data batch dan masa simpan (menu Produk + Inventaris).
Route::prefix('merchant')->name('merchant.')->middleware(['auth', 'role:merchant'])->group(function () {
    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');

    Route::get('/inventaris', [BatchController::class, 'index'])->name('inventory.index');
    Route::get('/inventaris/buat', [BatchController::class, 'create'])->name('inventory.create');
    Route::post('/inventaris', [BatchController::class, 'store'])->name('inventory.store');
    Route::get('/inventaris/{batch}/ubah', [BatchController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventaris/{batch}', [BatchController::class, 'update'])->name('inventory.update');
    Route::delete('/inventaris/{batch}', [BatchController::class, 'destroy'])->name('inventory.destroy');
});

// Rute penjaga peran untuk membuktikan middleware CheckRole bekerja.
Route::get('/area/merchant', fn () => 'Area merchant — middleware role bekerja.')
    ->middleware(['auth', 'role:merchant']);

Route::get('/area/admin', fn () => 'Area admin — middleware role bekerja.')
    ->middleware(['auth', 'role:admin']);

Route::get('/area/buyer', fn () => 'Area buyer — middleware role bekerja.')
    ->middleware(['auth', 'role:buyer']);

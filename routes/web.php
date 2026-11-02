<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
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

// Rute penjaga peran untuk membuktikan middleware CheckRole bekerja.
Route::get('/area/merchant', fn () => 'Area merchant — middleware role bekerja.')
    ->middleware(['auth', 'role:merchant']);

Route::get('/area/admin', fn () => 'Area admin — middleware role bekerja.')
    ->middleware(['auth', 'role:admin']);

Route::get('/area/buyer', fn () => 'Area buyer — middleware role bekerja.')
    ->middleware(['auth', 'role:buyer']);

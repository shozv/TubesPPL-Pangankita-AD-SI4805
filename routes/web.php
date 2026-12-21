<?php

use App\Http\Controllers\Admin\DisputeModerationController;
use App\Http\Controllers\Admin\EnvironmentMetricController;
use App\Http\Controllers\Admin\MerchantVerificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BuyerRegistrationController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClearanceCatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Merchant\BatchController;
use App\Http\Controllers\Merchant\DiscountRuleController;
use App\Http\Controllers\Merchant\HandoverController;
use App\Http\Controllers\Merchant\ImpactController;
use App\Http\Controllers\Merchant\ProductController;
use App\Http\Controllers\Merchant\ReportController;
use App\Http\Controllers\MerchantRegistrationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\OrderDisputeController;
use App\Http\Controllers\OrderHandoverController;
use App\Http\Controllers\OrderReviewController;
use App\Http\Controllers\PaymentController;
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
Route::post('/daftar-merchant', [MerchantRegistrationController::class, 'store'])->middleware(['guest', 'throttle:10,1']);

// Autentikasi multi-peran (UC-01) — pendaftaran pembeli, langsung aktif.
Route::get('/daftar', [BuyerRegistrationController::class, 'create'])->name('buyer.register')->middleware('guest');
Route::post('/daftar', [BuyerRegistrationController::class, 'store'])->middleware(['guest', 'throttle:10,1']);

// Dashboard penjual dan admin; pembeli diteruskan ke Katalog Pangan Clearance.
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

// PBI-05 & PBI-06 — Katalog Publik Pangan Clearance & Zero-Tolerance Delisting
Route::get('/katalog-clearance', [ClearanceCatalogController::class, 'index'])->name('catalog.clearance');
Route::get('/katalog-clearance/{batch}', [ClearanceCatalogController::class, 'show'])->name('catalog.clearance.show');

// PBI-08 — Keranjang Multi-Item dan Checkout (SKF-08 & SKNF-04), khusus pembeli (F-11)
Route::middleware(['auth', 'role:buyer'])->group(function () {
    Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
    Route::post('/keranjang/tambah/{batch}', [CartController::class, 'add'])->name('cart.add');
    Route::patch('/keranjang/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/keranjang/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');
});

// PBI-11 — Riwayat dan manajemen pesanan pembeli (termasuk status auto-cancel timeout & alasan pembatalan)
Route::middleware('auth')->group(function () {
    Route::get('/pesanan', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/pesanan/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/pesanan/{order}/batal', [OrderController::class, 'cancel'])->name('orders.cancel');
});

// PBI-10 — Kode serah terima QR/OTP sisi pembeli
Route::middleware('auth')->group(function () {
    Route::get('/pesanan/{order}/kode-serah-terima', [OrderHandoverController::class, 'show'])->name('orders.handover.show');
    Route::post('/pesanan/{order}/kode-serah-terima', [OrderHandoverController::class, 'issue'])->name('orders.handover.issue');
});

// PBI-09 — Halaman instruksi pembayaran dan simulasi bayar (SKF-09)
Route::middleware('auth')->group(function () {
    Route::get('/pesanan/{order}/bayar', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/pesanan/{order}/simulasi-bayar', [PaymentController::class, 'simulateSuccess'])->name('payments.simulate');
    Route::post('/pesanan/{order}/cek-status', [PaymentController::class, 'status'])->middleware('throttle:10,1')->name('payments.status');
});

// PBI-09 — Endpoint Webhook Server-to-Server dari Payment Gateway (dikecualikan dari CSRF di bootstrap/app.php)
Route::post('/webhooks/payment', [PaymentController::class, 'webhook'])->name('webhooks.payment');

// PBI-12 — Penyimpanan ulasan dan pengajuan dispute pembeli untuk pesanan selesai
Route::middleware(['auth', 'role:buyer'])->group(function () {
    Route::post('/pesanan/{order}/ulasan', [OrderReviewController::class, 'store'])->name('orders.review.store');
    Route::post('/pesanan/{order}/dispute', [OrderDisputeController::class, 'store'])->name('orders.dispute.store');
});

// PBI-12 — Pratinjau berkas bukti foto dispute privat (pembeli pemilik order, merchant terkait, atau admin)
Route::middleware('auth')->group(function () {
    Route::get('/pesanan/{order}/dispute/bukti', [OrderDisputeController::class, 'evidence'])->name('orders.dispute.evidence');
});

// PBI-01 — Pengelolaan data batch dan masa simpan (menu Produk + Inventaris).
Route::prefix('merchant')->name('merchant.')->middleware(['auth', 'role:merchant', 'merchant.verified'])->group(function () {
    Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
    Route::post('/produk', [ProductController::class, 'store'])->name('products.store');

    Route::get('/inventaris', [BatchController::class, 'index'])->name('inventory.index');
    Route::get('/inventaris/buat', [BatchController::class, 'create'])->name('inventory.create');
    Route::post('/inventaris', [BatchController::class, 'store'])->name('inventory.store');
    Route::get('/inventaris/{batch}/ubah', [BatchController::class, 'edit'])->name('inventory.edit');
    Route::put('/inventaris/{batch}', [BatchController::class, 'update'])->name('inventory.update');
    Route::delete('/inventaris/{batch}', [BatchController::class, 'destroy'])->name('inventory.destroy');

    // PBI-04 — Konfigurasi aturan dynamic pricing bertingkat
    Route::resource('aturan-diskon', DiscountRuleController::class)
        ->parameters(['aturan-diskon' => 'discountRule'])
        ->names('discount-rules')
        ->except(['create', 'show', 'edit']);

    // PBI-10 — Daftar pesanan siap ambil dan validasi serah terima QR/OTP
    Route::get('/serah-terima', [HandoverController::class, 'index'])->name('handover.index');
    Route::post('/serah-terima/validasi', [HandoverController::class, 'verify'])
        ->name('handover.verify')
        ->middleware('throttle:10,1');
});

// PBI-13 — Admin memverifikasi legalitas mitra toko.
Route::prefix('admin/verifikasi-merchant')->name('admin.merchants.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [MerchantVerificationController::class, 'index'])->name('index');
    Route::post('/{merchant}/setujui', [MerchantVerificationController::class, 'approve'])->name('approve');
    Route::post('/{merchant}/tolak', [MerchantVerificationController::class, 'reject'])->name('reject');
    Route::get('/{merchant}/dokumen/{type}', [MerchantVerificationController::class, 'document'])
        ->whereIn('type', ['legal', 'photo'])->name('document');
});

// PBI-12 — Admin memoderasi dan memutuskan dispute pembeli.
Route::prefix('admin/dispute')->name('admin.disputes.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [DisputeModerationController::class, 'index'])->name('index');
    Route::patch('/{dispute}', [DisputeModerationController::class, 'update'])->name('update');
    Route::get('/{dispute}/bukti', [DisputeModerationController::class, 'evidence'])->name('evidence');
});

// PBI-03 — notifikasi penjual (H-7/H-3/H-1) dan pembeli (kabar pesanan).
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

// PBI-14 — Laporan finansial & cost recovery penjual (hanya data toko sendiri).
Route::prefix('merchant')->name('merchant.')->middleware(['auth', 'role:merchant', 'merchant.verified'])->group(function () {
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    // PBI-15 — Metrik penyelamatan pangan penjual.
    Route::get('/dampak', [ImpactController::class, 'index'])->name('impact.index');
});

// PBI-15 — Metrik lingkungan global untuk Admin.
Route::middleware(['auth', 'role:admin'])->get('/admin/metrik-lingkungan', [EnvironmentMetricController::class, 'index'])->name('admin.impact.index');

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-11 — Auto-Cancel Timeout Pesanan (SKF-11).
 * Menambahkan kolom cancellation_reason pada tabel orders untuk mencatat alasan
 * pembatalan otomatis maupun manual (misalnya batas waktu pembayaran habis).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('cancellation_reason')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('cancellation_reason');
        });
    }
};

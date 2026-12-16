<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-10 — Validasi Serah Terima via QR Code/OTP (SKF-10 & UC-12).
 *
 * Tabel orders sudah memiliki pickup_code, code_type, expires_at (dipakai PBI-11
 * untuk batas waktu pembayaran), dan completed_at (waktu serah terima selesai).
 *
 * Migration ini menambahkan:
 * - Perluasan panjang pickup_code (64 karakter) + indeks unik (nullable)
 * - pickup_code_issued_at: waktu penerbitan kode serah terima setelah order paid
 * - pickup_code_expires_at: batas masa berlaku kode QR/OTP (terpisah dari expires_at PBI-11)
 * - pickup_verified_by: akun penjual/staf yang memvalidasi serah terima pesanan
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('pickup_code', 64)->nullable()->change();
            $table->unique('pickup_code');

            $table->timestamp('pickup_code_issued_at')->nullable()->after('code_type');
            $table->timestamp('pickup_code_expires_at')->nullable()->after('pickup_code_issued_at');
            $table->foreignId('pickup_verified_by')
                ->nullable()
                ->after('completed_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index('pickup_code_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('pickup_verified_by');
            $table->dropIndex(['pickup_code_expires_at']);
            $table->dropUnique(['pickup_code']);
            $table->dropColumn([
                'pickup_code_issued_at',
                'pickup_code_expires_at',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('pickup_code', 20)->nullable()->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-13 — jejak keputusan verifikasi merchant.
 * Tabel merchants sudah punya legal_doc_path, verification_status, verified_at.
 * Yang ditambah: foto toko, alasan penolakan, dan admin yang memutuskan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->string('store_photo_path')->nullable()->after('legal_doc_path');
            $table->text('rejection_reason')->nullable()->after('verification_status');
            $table->foreignId('verified_by')->nullable()->after('verified_at')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn(['store_photo_path', 'rejection_reason']);
        });
    }
};

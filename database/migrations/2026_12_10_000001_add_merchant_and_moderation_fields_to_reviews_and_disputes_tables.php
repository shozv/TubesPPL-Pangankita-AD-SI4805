<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-12 — Penilaian Mutu Pangan dan Komplain/Dispute (SKF-15).
 *
 * Tabel `reviews` dan `disputes` sudah dibuat pada migration fondasi
 * `2026_10_31_000010_create_reviews_and_disputes_tables.php`.
 *
 * Migration tambahan ini melengkapi struktur data tanpa mengubah migration lama:
 * - `reviews`: menambah `merchant_id` (relasi langsung ke toko) beserta indeks `(merchant_id, rating)`.
 * - `disputes`: menambah `merchant_id`, `description` (deskripsi detail masalah terpisah dari `reason`),
 *   `resolved_by` (admin pemutus sengketa), indeks unik `order_id` (1 dispute per pesanan sesuai ERD),
 *   serta indeks `(merchant_id, status)`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->foreignId('merchant_id')
                ->nullable()
                ->after('user_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->index(['merchant_id', 'rating']);
        });

        Schema::table('disputes', function (Blueprint $table) {
            $table->unique('order_id');

            $table->foreignId('merchant_id')
                ->nullable()
                ->after('user_id')
                ->constrained('merchants')
                ->cascadeOnDelete();

            $table->text('description')
                ->nullable()
                ->after('reason');

            $table->foreignId('resolved_by')
                ->nullable()
                ->after('resolved_at')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(['merchant_id', 'status']);
        });

        DB::statement(
            'UPDATE reviews SET merchant_id = (SELECT orders.merchant_id FROM orders WHERE orders.id = reviews.order_id) WHERE merchant_id IS NULL'
        );

        DB::statement(
            'UPDATE disputes SET merchant_id = (SELECT orders.merchant_id FROM orders WHERE orders.id = disputes.order_id) WHERE merchant_id IS NULL'
        );
    }

    public function down(): void
    {
        Schema::table('disputes', function (Blueprint $table) {
            $table->dropForeign(['resolved_by']);
            $table->dropForeign(['merchant_id']);
            $table->dropIndex(['merchant_id', 'status']);
            $table->index('order_id');
            $table->dropUnique(['order_id']);
            $table->dropColumn(['merchant_id', 'description', 'resolved_by']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropForeign(['merchant_id']);
            $table->dropIndex(['merchant_id', 'rating']);
            $table->dropColumn('merchant_id');
        });
    }
};

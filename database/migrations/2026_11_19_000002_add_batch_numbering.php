<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nomor batch otomatis (PBI-01, TD-09). Hanya menambah struktur: tidak ada baris lama yang diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Registri nomor batch buatan sistem. Baris tetap ada saat batch dihapus (batch_id menjadi NULL),
        // sehingga indeks unik menolak nomor yang sama dipakai ulang dalam satu toko.
        Schema::create('batch_numbers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merchant_id')->constrained('merchants')->cascadeOnDelete();
            $table->unsignedBigInteger('sequence');
            $table->string('lot_number', 50);
            $table->foreignId('batch_id')->nullable()->unique()->constrained('batches')->nullOnDelete();
            $table->timestamps();

            $table->unique(['merchant_id', 'sequence']);
            $table->unique(['merchant_id', 'lot_number']);
        });

        // LOT asli dari produsen, opsional; terpisah dari nomor batch internal di lot_number.
        Schema::table('batches', function (Blueprint $table) {
            $table->string('manufacturer_lot', 50)->nullable()->after('lot_number');
        });
    }

    public function down(): void
    {
        Schema::table('batches', function (Blueprint $table) {
            $table->dropColumn('manufacturer_lot');
        });

        Schema::dropIfExists('batch_numbers');
    }
};

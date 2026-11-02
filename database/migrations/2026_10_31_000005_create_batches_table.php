<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->string('lot_number', 50);
            $table->decimal('qty_available', 12, 2)->default(0);
            $table->decimal('cost_price', 12, 2);
            $table->decimal('normal_price', 12, 2);
            $table->decimal('clearance_price', 12, 2)->nullable();
            $table->date('expiry_date');
            $table->string('status', 20)->default('normal');
            $table->timestamp('received_at')->nullable();
            $table->timestamps();

            $table->unique(['product_id', 'lot_number']);
            $table->index('expiry_date');
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('batches');
    }
};

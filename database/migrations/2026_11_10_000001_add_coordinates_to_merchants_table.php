<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            if (! Schema::hasColumn('merchants', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable()->after('district');
            }

            if (! Schema::hasColumn('merchants', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
            }
        });

        // Jika kolom sudah ada sebelumnya (dari skema awal decimal 10,7), sesuaikan presisi ke (10,8) dan (11,8) di MySQL
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE merchants MODIFY latitude DECIMAL(10,8) NULL');
            DB::statement('ALTER TABLE merchants MODIFY longitude DECIMAL(11,8) NULL');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('merchants', function (Blueprint $table) {
            if (Schema::hasColumn('merchants', 'latitude')) {
                $table->dropColumn('latitude');
            }
            if (Schema::hasColumn('merchants', 'longitude')) {
                $table->dropColumn('longitude');
            }
        });
    }
};


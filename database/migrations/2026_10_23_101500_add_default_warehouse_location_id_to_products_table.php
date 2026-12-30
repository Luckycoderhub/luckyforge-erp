<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'default_warehouse_location_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('default_warehouse_location_id')->nullable()->after('unit_of_measure_id')->constrained('warehouse_locations')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'default_warehouse_location_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('default_warehouse_location_id');
            });
        }
    }
};

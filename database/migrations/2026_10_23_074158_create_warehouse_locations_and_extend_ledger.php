<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Warehouse Sub-Locations (Aisle, Rack, Shelf, Bin)
        Schema::create('warehouse_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
            $table->string('code', 64); // e.g. A01-R02-S1-B04
            $table->string('aisle', 32)->nullable();
            $table->string('rack', 32)->nullable();
            $table->string('shelf', 32)->nullable();
            $table->string('bin', 32)->nullable();
            $table->decimal('max_capacity', 15, 4)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['warehouse_id', 'code']);
            $table->index(['warehouse_id', 'is_active']);
        });

        // 2. Extend Double-Entry Stock Movement Ledger
        if (Schema::hasTable('stock_movements') && !Schema::hasColumn('stock_movements', 'warehouse_location_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->foreignId('warehouse_location_id')->nullable()->after('warehouse_id')
                    ->constrained('warehouse_locations')->nullOnDelete();
                $table->index(['warehouse_location_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('stock_movements', 'warehouse_location_id')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                $table->dropConstrainedForeignId('warehouse_location_id');
            });
        }
        Schema::dropIfExists('warehouse_locations');
    }
};
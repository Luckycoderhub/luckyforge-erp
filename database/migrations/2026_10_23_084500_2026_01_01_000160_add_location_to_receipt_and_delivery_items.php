<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('goods_receipt_items') && !Schema::hasColumn('goods_receipt_items', 'warehouse_location_id')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                $table->foreignId('warehouse_location_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('warehouse_locations')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('delivery_items') && !Schema::hasColumn('delivery_items', 'warehouse_location_id')) {
            Schema::table('delivery_items', function (Blueprint $table) {
                $table->foreignId('warehouse_location_id')
                    ->nullable()
                    ->after('product_id')
                    ->constrained('warehouse_locations')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('goods_receipt_items') && Schema::hasColumn('goods_receipt_items', 'warehouse_location_id')) {
            Schema::table('goods_receipt_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('warehouse_location_id');
            });
        }

        if (Schema::hasTable('delivery_items') && Schema::hasColumn('delivery_items', 'warehouse_location_id')) {
            Schema::table('delivery_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('warehouse_location_id');
            });
        }
    }
};

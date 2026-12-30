<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Sales Order Items
        if (Schema::hasTable('sales_order_items')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('sales_order_items', 'tax_rate_id')) {
                    $table->foreignId('tax_rate_id')->nullable()->after('warranty_plan_id')
                        ->constrained('tax_rates')->restrictOnDelete();
                    $table->decimal('tax_percent', 5, 2)->default(18.00)->after('tax_rate_id');
                    $table->decimal('tax_amount', 15, 4)->default(0.0000)->after('tax_percent');
                    $table->decimal('line_subtotal', 15, 4)->default(0.0000)->after('tax_amount');
                    $table->decimal('line_total', 15, 4)->default(0.0000)->after('line_subtotal');
                }
            });
        }

        // 2. Purchase Order Items
        if (Schema::hasTable('purchase_order_items')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                if (!Schema::hasColumn('purchase_order_items', 'tax_rate_id')) {
                    $table->foreignId('tax_rate_id')->nullable()->after('product_id')
                        ->constrained('tax_rates')->restrictOnDelete();
                    $table->decimal('tax_percent', 5, 2)->default(18.00)->after('tax_rate_id');
                    $table->decimal('tax_amount', 15, 4)->default(0.0000)->after('tax_percent');
                    $table->decimal('line_subtotal', 15, 4)->default(0.0000)->after('tax_amount');
                    $table->decimal('line_total', 15, 4)->default(0.0000)->after('line_subtotal');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sales_order_items') && Schema::hasColumn('sales_order_items', 'tax_rate_id')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->dropForeign(['tax_rate_id']);
                $table->dropColumn(['tax_rate_id', 'tax_percent', 'tax_amount', 'line_subtotal', 'line_total']);
            });
        }

        if (Schema::hasTable('purchase_order_items') && Schema::hasColumn('purchase_order_items', 'tax_rate_id')) {
            Schema::table('purchase_order_items', function (Blueprint $table) {
                $table->dropForeign(['tax_rate_id']);
                $table->dropColumn(['tax_rate_id', 'tax_percent', 'tax_amount', 'line_subtotal', 'line_total']);
            });
        }
    }
};

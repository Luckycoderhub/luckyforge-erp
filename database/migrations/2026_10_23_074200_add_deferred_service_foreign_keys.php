<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_tickets')
            && Schema::hasColumn('service_tickets', 'invoice_id')
            && Schema::hasTable('invoices')) {
            Schema::table('service_tickets', function (Blueprint $table) {
                $table->foreign('invoice_id')
                    ->references('id')
                    ->on('invoices')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('service_ticket_items')
            && Schema::hasColumn('service_ticket_items', 'product_id')
            && Schema::hasTable('products')) {
            Schema::table('service_ticket_items', function (Blueprint $table) {
                $table->foreign('product_id')
                    ->references('id')
                    ->on('products')
                    ->nullOnDelete();
            });
        }

        if (Schema::hasTable('service_ticket_items')
            && Schema::hasColumn('service_ticket_items', 'warehouse_location_id')
            && Schema::hasTable('warehouse_locations')) {
            Schema::table('service_ticket_items', function (Blueprint $table) {
                $table->foreign('warehouse_location_id')
                    ->references('id')
                    ->on('warehouse_locations')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_ticket_items')
            && Schema::hasColumn('service_ticket_items', 'warehouse_location_id')) {
            Schema::table('service_ticket_items', function (Blueprint $table) {
                $table->dropForeign(['warehouse_location_id']);
            });
        }

        if (Schema::hasTable('service_ticket_items')
            && Schema::hasColumn('service_ticket_items', 'product_id')) {
            Schema::table('service_ticket_items', function (Blueprint $table) {
                $table->dropForeign(['product_id']);
            });
        }

        if (Schema::hasTable('service_tickets')
            && Schema::hasColumn('service_tickets', 'invoice_id')) {
            Schema::table('service_tickets', function (Blueprint $table) {
                $table->dropForeign(['invoice_id']);
            });
        }
    }
};

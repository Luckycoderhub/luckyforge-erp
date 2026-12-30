<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('credit_note_items')) {
            Schema::table('credit_note_items', function (Blueprint $table) {
                if (!Schema::hasColumn('credit_note_items', 'invoice_item_id')) {
                    $table->foreignId('invoice_item_id')->nullable()->after('sales_order_item_id')
                        ->constrained('sales_order_items')->nullOnDelete();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('credit_note_items') && Schema::hasColumn('credit_note_items', 'invoice_item_id')) {
            Schema::table('credit_note_items', function (Blueprint $table) {
                $table->dropForeign(['invoice_item_id']);
                $table->dropColumn('invoice_item_id');
            });
        }
    }
};

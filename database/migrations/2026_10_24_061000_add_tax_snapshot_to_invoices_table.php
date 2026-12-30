<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (!Schema::hasColumn('invoices', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 15, 4)->default(0.0000)->after('due_date');
            }
            if (!Schema::hasColumn('invoices', 'tax_rate_id')) {
                $table->foreignId('tax_rate_id')
                    ->nullable()
                    ->after('subtotal_amount')
                    ->constrained('tax_rates')
                    ->restrictOnDelete();
            }
            if (!Schema::hasColumn('invoices', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0.00)->after('tax_rate_id');
            }
            if (!Schema::hasColumn('invoices', 'tax_amount')) {
                $table->decimal('tax_amount', 15, 4)->default(0.0000)->after('tax_rate');
            }
            if (!Schema::hasColumn('invoices', 'cgst_rate')) {
                $table->decimal('cgst_rate', 5, 2)->default(0.00)->after('tax_amount');
            }
            if (!Schema::hasColumn('invoices', 'cgst_amount')) {
                $table->decimal('cgst_amount', 15, 4)->default(0.0000)->after('cgst_rate');
            }
            if (!Schema::hasColumn('invoices', 'sgst_rate')) {
                $table->decimal('sgst_rate', 5, 2)->default(0.00)->after('cgst_amount');
            }
            if (!Schema::hasColumn('invoices', 'sgst_amount')) {
                $table->decimal('sgst_amount', 15, 4)->default(0.0000)->after('sgst_rate');
            }
            if (!Schema::hasColumn('invoices', 'igst_rate')) {
                $table->decimal('igst_rate', 5, 2)->default(0.00)->after('sgst_amount');
            }
            if (!Schema::hasColumn('invoices', 'igst_amount')) {
                $table->decimal('igst_amount', 15, 4)->default(0.0000)->after('igst_rate');
            }
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            if (Schema::hasColumn('invoices', 'tax_rate_id')) {
                $table->dropForeign(['tax_rate_id']);
            }
            $table->dropColumn([
                'subtotal_amount',
                'tax_rate_id',
                'tax_rate',
                'tax_amount',
                'cgst_rate',
                'cgst_amount',
                'sgst_rate',
                'sgst_amount',
                'igst_rate',
                'igst_amount',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->default('LuckyForge ERP');
            $table->string('company_tagline')->nullable()->default('Advanced Industrial & Fabrication Solutions');
            $table->string('tax_id')->nullable()->default('GSTIN23AAACS1234F1Z5');
            $table->string('email')->nullable()->default('billing@enterprisepro.local');
            $table->string('phone')->nullable()->default('+1 (800) 555-0199');
            $table->text('address')->nullable();
            $table->string('currency_symbol', 8)->default('$');
            $table->decimal('default_tax_rate', 5, 2)->default(0.00);
            $table->string('bank_name')->nullable();
            $table->string('bank_account_name')->nullable();
            $table->string('bank_account_number')->nullable();
            $table->string('bank_swift_bic')->nullable();
            $table->text('invoice_terms')->nullable();
            $table->text('delivery_terms')->nullable();
            $table->text('po_terms')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};

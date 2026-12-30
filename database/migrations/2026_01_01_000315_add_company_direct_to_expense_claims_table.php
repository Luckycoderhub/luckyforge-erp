<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            $table->foreignId('employee_id')->nullable()->change();
            $table->boolean('is_company_direct')->default(false)->after('employee_id');
            $table->string('payee_vendor_name', 128)->nullable()->after('is_company_direct');
            $table->string('payment_method', 64)->nullable()->after('payee_vendor_name');
        });
    }

    public function down(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            $table->dropColumn([
                'is_company_direct',
                'payee_vendor_name',
                'payment_method',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            if (!Schema::hasColumn('expense_claims', 'disbursement_mode')) {
                $table->string('disbursement_mode', 32)->default('direct_bank')->after('status');
            }
        });

        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'reimbursements')) {
                $table->decimal('reimbursements', 10, 2)->default(0.00)->after('gross_earnings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            if (Schema::hasColumn('expense_claims', 'disbursement_mode')) {
                $table->dropColumn('disbursement_mode');
            }
        });

        Schema::table('payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('payrolls', 'reimbursements')) {
                $table->dropColumn('reimbursements');
            }
        });
    }
};

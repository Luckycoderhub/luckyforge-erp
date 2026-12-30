<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payrolls', function (Blueprint $table) {
            $table->id();
            $table->string('payroll_code', 32)->unique();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('month', 7); // YYYY-MM
            $table->integer('attendance_days')->default(0);
            $table->decimal('total_hours_worked', 7, 2)->default(0.00);

            // Gross Earnings Breakdown
            $table->decimal('basic_salary', 10, 2)->default(0.00);
            $table->decimal('hra', 10, 2)->default(0.00);
            $table->decimal('conveyance_allowance', 10, 2)->default(0.00);
            $table->decimal('special_allowance', 10, 2)->default(0.00);
            $table->decimal('gross_earnings', 10, 2)->default(0.00);

            // Statutory Deductions
            $table->decimal('provident_fund', 10, 2)->default(0.00);
            $table->decimal('esic', 10, 2)->default(0.00);
            $table->decimal('professional_tax', 10, 2)->default(0.00);
            $table->decimal('income_tax_tds', 10, 2)->default(0.00);
            $table->decimal('total_deductions', 10, 2)->default(0.00);

            // Net Payable
            $table->decimal('net_salary', 10, 2)->default(0.00);

            // Status & Audit
            $table->enum('status', ['draft', 'approved', 'paid'])->default('draft');
            $table->string('payment_method', 32)->default('bank_transfer');
            $table->date('payment_date')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('generated_by_id')->constrained('users');
            $table->timestamps();

            $table->unique(['employee_id', 'month']);
            $table->index(['month', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payrolls');
    }
};

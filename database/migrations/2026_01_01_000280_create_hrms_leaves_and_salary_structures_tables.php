<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Leave Types & Policies
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 64)->unique(); // Paid Leave, Casual Leave, Sick Leave
            $table->string('code', 16)->unique(); // PL, CL, SL
            $table->unsignedSmallInteger('annual_quota')->default(12);
            $table->boolean('is_paid')->default(true);
            $table->string('color', 32)->default('#10b981');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Employee Annual Leave Allocations / Balances
        Schema::create('leave_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->decimal('allocated_days', 4, 1)->default(12.0);
            $table->decimal('used_days', 4, 1)->default(0.0);
            $table->timestamps();

            $table->unique(['employee_id', 'leave_type_id', 'year']);
        });

        // 3. Leave Requests & Approval Registry
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->string('request_code', 32)->unique(); // LV-2026-0001
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('total_days', 4, 1);
            $table->text('reason');
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->foreignId('action_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('action_at')->nullable();
            $table->text('manager_notes')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['start_date', 'end_date']);
        });

        // 4. Individualized Salary Structures (Per-Person Compensation)
        if (!Schema::hasTable('salary_structures')) {
            Schema::create('salary_structures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
                $table->decimal('monthly_ctc', 12, 2)->default(0.00);
                $table->decimal('basic_salary', 12, 2)->default(0.00);
                $table->decimal('hra', 12, 2)->default(0.00);
                $table->decimal('special_allowance', 12, 2)->default(0.00);
                $table->decimal('conveyance_allowance', 12, 2)->default(0.00);
                $table->boolean('is_pf_applicable')->default(true);
                $table->boolean('is_esi_applicable')->default(false);
                $table->boolean('is_pt_applicable')->default(true);
                $table->decimal('custom_tds_monthly', 10, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_allocations');
        Schema::dropIfExists('leave_types');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Expense Categories Master (Travel, Lodging, Meals, Fuel, Site Spares, etc.)
        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique(); // e.g. EXP-TRAVEL, EXP-HOTEL, EXP-MEALS
            $table->string('name', 128); // e.g. Travel & Transport, Site Accommodation
            $table->text('description')->nullable();
            $table->decimal('max_limit', 12, 2)->nullable(); // Per-claim policy threshold
            $table->boolean('requires_receipt')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Expense Claims Header
        Schema::create('expense_claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 32)->unique(); // EXP-YYYYMM-XXXX
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->string('title', 255); // e.g. On-site Breakdown Maintenance Expenses at Pune Plant
            $table->text('description')->nullable();
            $table->date('claim_date');
            $table->enum('status', [
                'draft',
                'submitted',
                'approved',
                'rejected',
                'reimbursed',
            ])->default('draft');

            $table->decimal('total_amount', 12, 2)->default(0.00);
            $table->decimal('approved_amount', 12, 2)->default(0.00);
            $table->foreignId('approved_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('payment_reference', 128)->nullable(); // e.g., UTR-8923482394
            $table->dateTime('reimbursed_at')->nullable();

            // Link to field service ticket if incurred during site breakdown job
            $table->foreignId('service_ticket_id')->nullable()->constrained('service_tickets')->nullOnDelete();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['employee_id', 'status']);
            $table->index(['status']);
        });

        // 3. Itemized Receipts & Expense Lines
        Schema::create('expense_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_claim_id')->constrained('expense_claims')->cascadeOnDelete();
            $table->foreignId('expense_category_id')->constrained('expense_categories')->restrictOnDelete();
            $table->date('expense_date');
            $table->string('description', 255);
            $table->string('merchant_name', 128)->nullable();
            $table->decimal('amount', 12, 2)->default(0.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->string('receipt_path', 255)->nullable();
            $table->boolean('is_approved')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_items');
        Schema::dropIfExists('expense_claims');
        Schema::dropIfExists('expense_categories');
    }
};

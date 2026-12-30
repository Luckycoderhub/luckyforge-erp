<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Warranty Master Policies
        if (!Schema::hasTable('warranty_plans')) {
            Schema::create('warranty_plans', function (Blueprint $table) {
                $table->id();
                $table->string('code', 32)->unique();
                $table->string('name', 128);
                $table->integer('duration_months')->default(12);
                $table->string('coverage_type', 64)->default('comprehensive');
                $table->text('terms_and_conditions')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Attach Warranty Plan to Sales Order Items
        if (Schema::hasTable('sales_order_items') && !Schema::hasColumn('sales_order_items', 'warranty_plan_id')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->foreignId('warranty_plan_id')->nullable()->after('product_id')->constrained('warranty_plans')->nullOnDelete();
            });
        }

        // 3. Direct Commercial Services & Add-Ons on Sales Orders
        if (!Schema::hasTable('sales_order_services')) {
            Schema::create('sales_order_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
                $table->string('service_name', 255);
                $table->decimal('charge_amount', 15, 4)->default(0.0000);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 4. Customer Active Product Warranty Registry
        if (!Schema::hasTable('product_warranties')) {
            Schema::create('product_warranties', function (Blueprint $table) {
                $table->id();
                $table->string('warranty_number', 64)->unique();
                $table->string('serial_number', 128)->nullable()->index();
                $table->foreignId('customer_id')->constrained('partners')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('warranty_plan_id')->constrained('warranty_plans');
                $table->foreignId('sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
                $table->foreignId('delivery_note_id')->nullable()->constrained('delivery_notes')->nullOnDelete();
                $table->date('start_date');
                $table->date('end_date')->index();
                $table->string('status', 32)->default('active')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Warranty Claims / RMA Tickets
        if (!Schema::hasTable('warranty_claims')) {
            Schema::create('warranty_claims', function (Blueprint $table) {
                $table->id();
                $table->string('claim_number', 64)->unique();
                $table->foreignId('product_warranty_id')->constrained('product_warranties')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('partners');
                $table->date('claim_date');
                $table->string('reported_defect', 255);
                $table->string('priority', 32)->default('medium');
                $table->string('status', 32)->default('submitted')->index();
                $table->string('resolution_type', 32)->nullable();
                $table->decimal('service_charge', 15, 4)->default(0.0000);
                $table->text('diagnostic_notes')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('product_warranties');
        Schema::dropIfExists('sales_order_services');
        if (Schema::hasColumn('sales_order_items', 'warranty_plan_id')) {
            Schema::table('sales_order_items', function (Blueprint $table) {
                $table->dropConstrainedForeignId('warranty_plan_id');
            });
        }
        Schema::dropIfExists('warranty_plans');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Service Master Catalog (Diagnostic visits, labor rates, AMC contracts)
        Schema::create('service_items', function (Blueprint $table) {
            $table->id();
            $table->string('service_code', 32)->unique(); // e.g., SVC-001
            $table->string('name', 128); // e.g., On-Site CNC Breakdown Diagnostic & Repair
            $table->string('sac_code', 16)->default('9987'); // Services Accounting Code (Machinery Maintenance & Repair)
            $table->enum('billing_type', ['fixed_visit', 'hourly', 'contract'])->default('fixed_visit');
            $table->decimal('standard_rate', 12, 2)->default(1500.00);
            $table->decimal('tax_percent', 5, 2)->default(18.00);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Machine Repair Work Orders / Job Cards
        Schema::create('service_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number', 32)->unique(); // JOB-YYYYMM-XXXX
            $table->foreignId('customer_id')->constrained('partners')->restrictOnDelete();
            $table->foreignId('assigned_technician_id')->nullable()->constrained('employees')->nullOnDelete();

            // Machine Context & Site Telemetry
            $table->string('machine_name', 128); // e.g., 3kW CNC Fiber Laser Cutter
            $table->string('machine_serial_no', 64)->nullable();
            $table->string('site_location', 255); // Customer plant / shopfloor address
            $table->enum('priority', ['normal', 'high', 'urgent_line_down'])->default('normal');
            $table->text('fault_description'); // e.g., Servo drive overload, hydraulic pressure loss
            $table->text('root_cause_analysis')->nullable();
            $table->text('resolution_summary')->nullable();

            // Status Lifecycle
            $table->enum('status', [
                'logged',
                'technician_dispatched',
                'in_progress',
                'completed',
                'invoiced',
                'cancelled',
            ])->default('logged');

            $table->boolean('is_warranty_covered')->default(false);
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('dispatched_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            // Financial Summary
            $table->decimal('total_labor_amount', 12, 2)->default(0.00);
            $table->decimal('total_parts_amount', 12, 2)->default(0.00);
            $table->decimal('total_tax_amount', 12, 2)->default(0.00);
            $table->decimal('grand_total', 12, 2)->default(0.00);

            $table->unsignedBigInteger('invoice_id')->nullable();
            $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'status']);
            $table->index(['assigned_technician_id', 'status']);
        });

        // 3. Service Ticket Items (Labor Lines + Warehouse Spare Parts)
        Schema::create('service_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_ticket_id')->constrained('service_tickets')->cascadeOnDelete();
            $table->enum('item_type', ['service', 'spare_part'])->default('service');
            $table->foreignId('service_item_id')->nullable()->constrained('service_items')->nullOnDelete();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('description', 255);
            $table->string('hsn_sac_code', 16)->nullable();
            $table->decimal('quantity', 10, 2)->default(1.00);
            $table->decimal('unit_price', 12, 2)->default(0.00);
            $table->decimal('tax_percent', 5, 2)->default(18.00);
            $table->decimal('tax_amount', 12, 2)->default(0.00);
            $table->decimal('line_total', 12, 2)->default(0.00);
            $table->boolean('is_covered_by_warranty')->default(false);
            $table->unsignedBigInteger('warehouse_location_id')->nullable();
            $table->timestamps();
        });

        // Relax foreign key on invoices.sales_order_id so direct service billing is supported
        if (Schema::hasTable('invoices') && Schema::hasColumn('invoices', 'sales_order_id')) {
            try {
                Schema::table('invoices', function (Blueprint $table) {
                    $table->unsignedBigInteger('sales_order_id')->nullable()->change();
                });
            } catch (Throwable $e) {
                // Ignore if driver lacks native change support
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_ticket_items');
        Schema::dropIfExists('service_tickets');
        Schema::dropIfExists('service_items');
    }
};

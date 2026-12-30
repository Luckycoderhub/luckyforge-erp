<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('partners')->cascadeOnDelete();
            $table->string('equipment_code', 32)->unique(); // e.g. EQP-2026-0001
            $table->string('model_name', 128); // e.g. CNC Fiber Laser 3kW FiberMaster
            $table->string('serial_number', 64)->unique();
            $table->string('plant_location', 255)->nullable(); // e.g. Shopfloor Bay 3, Pune Plant
            $table->date('installation_date')->nullable();
            $table->date('warranty_expiry_date')->nullable();
            $table->string('amc_status', 32)->default('under_warranty'); // under_warranty, active_amc, expired, none
            $table->date('amc_expiry_date')->nullable();
            $table->text('technical_specs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['customer_id', 'amc_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_equipment');
    }
};

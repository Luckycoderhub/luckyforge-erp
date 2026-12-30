<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturing_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturing_order_id')->constrained('manufacturing_orders')->cascadeOnDelete();
            $table->unsignedInteger('sequence')->default(1);
            $table->string('name', 64);
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['manufacturing_order_id', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_operations');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturing_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturing_order_id')->constrained('manufacturing_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('planned_quantity', 15, 4);
            $table->decimal('consumed_quantity', 15, 4)->default(0.0000);
            $table->decimal('unit_cost', 15, 4)->default(0.0000);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['manufacturing_order_id', 'product_id'], 'mo_items_order_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_order_items');
    }
};

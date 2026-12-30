<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sales_order_id')->constrained('sales_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('ordered_quantity', 15, 4);
            $table->decimal('reserved_quantity', 15, 4)->default(0.0000);
            $table->decimal('delivered_quantity', 15, 4)->default(0.0000);
            $table->decimal('unit_price', 15, 4)->default(0.0000);
            $table->decimal('total_price', 15, 4)->default(0.0000);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['sales_order_id', 'product_id'], 'so_items_order_product_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_order_items');
    }
};

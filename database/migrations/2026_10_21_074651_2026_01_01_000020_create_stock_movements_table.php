<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->foreignId('warehouse_id')->constrained('warehouses')->restrictOnDelete();
            $table->string('type', 32)->index();
            $table->enum('direction', ['in', 'out'])->index();
            $table->decimal('quantity', 15, 4);
            $table->decimal('unit_cost', 15, 4)->default(0.0000);
            $table->nullableMorphs('reference');
            $table->text('notes')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();

            // Compound performance index for balance calculations
            $table->index(['product_id', 'warehouse_id', 'direction']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};

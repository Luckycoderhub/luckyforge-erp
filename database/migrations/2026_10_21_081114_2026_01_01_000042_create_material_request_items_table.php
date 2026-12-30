<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_request_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_request_id')->constrained('material_requests')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('required_quantity', 15, 4);
            $table->decimal('ordered_quantity', 15, 4)->default(0.0000);
            $table->decimal('received_quantity', 15, 4)->default(0.0000);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['material_request_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_request_items');
    }
};

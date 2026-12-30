<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boms', function (Blueprint $table) {
            $table->id();
            $table->string('bom_number', 64)->unique();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->unsignedInteger('revision')->default(1);
            $table->decimal('output_quantity', 15, 4)->default(1.0000);
            $table->string('status', 32)->default('draft')->index();
            $table->boolean('is_active')->default(false)->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Enforce unique revision numbers per product
            $table->unique(['product_id', 'revision']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boms');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_sidebar_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sidebar_item_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_hidden')->default(false);
            $table->integer('custom_sort_order')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'sidebar_item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_sidebar_preferences');
    }
};

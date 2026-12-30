<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sidebar_items', function (Blueprint $table) {
            $table->id();
            $table->string('section_label')->nullable();
            $table->string('section_color')->nullable()->default('#6366f1');
            $table->string('label');
            $table->string('route');
            $table->string('route_pattern')->nullable();
            $table->string('tooltip')->nullable();
            $table->string('icon')->default('circle');
            $table->string('permission')->nullable();
            $table->json('roles')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
            $table->index('section_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sidebar_items');
    }
};

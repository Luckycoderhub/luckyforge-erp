<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('custom_svg_icons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 50)->unique();
            $table->text('path_data');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('custom_svg_icons');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_page_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('status_code')->unique();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->string('badge_text')->nullable();
            $table->text('message');
            $table->string('theme_color', 32)->default('#6366f1');
            $table->enum('media_type', ['image', 'video', 'none'])->default('image');
            $table->string('image_path')->nullable();
            $table->string('image_url')->nullable();
            $table->string('video_path')->nullable();
            $table->string('video_url')->nullable();
            $table->boolean('video_autoplay')->default(true);
            $table->boolean('video_loop')->default(true);
            $table->boolean('video_muted')->default(true);
            $table->boolean('video_controls')->default(false);
            $table->string('primary_button_text')->default('Back to Dashboard');
            $table->string('primary_button_url')->default('/dashboard');
            $table->string('secondary_button_text')->nullable()->default('Go Back');
            $table->string('secondary_button_url')->nullable();
            $table->boolean('show_quick_links')->default(true);
            $table->boolean('show_support_contact')->default(true);
            $table->string('support_email')->nullable()->default('support@enterprisepro.local');
            $table->boolean('is_active')->default(true);
            $table->text('custom_html')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_page_settings');
    }
};

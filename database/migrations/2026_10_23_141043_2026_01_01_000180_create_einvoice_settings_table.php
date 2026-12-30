<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('einvoice_settings', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32)->default('nic'); // nic_direct, cleartax, masters_india, iris
            $table->enum('environment', ['sandbox', 'production'])->default('sandbox');
            $table->string('sandbox_base_url')->default('https://einv-apisandbox.nic.in');
            $table->string('production_base_url')->default('https://einvoice1.gst.gov.in');
            $table->string('client_id')->nullable();
            $table->string('client_secret')->nullable();
            $table->string('username')->nullable(); // GSP / Portal API Username
            $table->text('password')->nullable();   // Encrypted GSP / Portal API Password
            $table->string('gstin', 15)->nullable();
            $table->text('auth_token')->nullable(); // Cached bearer/session token
            $table->timestamp('token_expires_at')->nullable();
            $table->boolean('auto_generate_on_delivery')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('einvoice_settings');
    }
};
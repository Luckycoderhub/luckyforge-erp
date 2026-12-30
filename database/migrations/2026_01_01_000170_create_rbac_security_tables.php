<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Roles Table
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64);
                $table->string('slug', 64)->unique();
                $table->string('description', 255)->nullable();
                $table->string('badge_color', 32)->default('indigo'); // e.g., indigo, emerald, amber, purple, blue, rose
                $table->boolean('is_system')->default(false); // System roles cannot be deleted
                $table->timestamps();
            });
        }

        // 2. Permissions Table
        if (!Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('module', 64)->index(); // Inventory, Manufacturing, Sales, Warranty, Purchasing, Admin
                $table->string('name', 128);          // Human-readable title
                $table->string('slug', 128)->unique(); // Internal ability slug
                $table->string('description', 255)->nullable();
                $table->timestamps();
            });
        }

        // 3. Role-Permission Matrix Pivot
        if (!Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->primary(['role_id', 'permission_id']);
            });
        }

        // 4. User-Role Assignment Pivot
        if (!Schema::hasTable('role_user')) {
            Schema::create('role_user', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->primary(['user_id', 'role_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};

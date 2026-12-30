<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'is_active')) {
            $hasRoleColumn = Schema::hasColumn('users', 'role');

            Schema::table('users', function (Blueprint $table) use ($hasRoleColumn) {
                $column = $table->boolean('is_active')->default(true);
                $column->after($hasRoleColumn ? 'role' : 'email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('is_active');
            });
        }
    }
};

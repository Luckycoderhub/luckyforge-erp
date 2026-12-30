<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && !Schema::hasColumn('employees', 'basic_salary')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->decimal('basic_salary', 10, 2)->nullable()->default(null)->after('employment_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'basic_salary')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('basic_salary');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && !Schema::hasColumn('products', 'warranty_plan_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->foreignId('warranty_plan_id')->nullable()->after('unit_of_measure_id')->constrained('warranty_plans')->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'warranty_plan_id')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropConstrainedForeignId('warranty_plan_id');
            });
        }
    }
};

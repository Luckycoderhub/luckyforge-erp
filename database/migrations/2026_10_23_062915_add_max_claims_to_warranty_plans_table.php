<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranty_plans', function (Blueprint $table) {
            $table->unsignedInteger('max_claims')->nullable()->after('coverage_type')
                ->comment('Null or 0 = Unlimited claims during validity; 1 = One-time warranty; N = Max allowed claims');
        });
    }

    public function down(): void
    {
        Schema::table('warranty_plans', function (Blueprint $table) {
            $table->dropColumn('max_claims');
        });
    }
};

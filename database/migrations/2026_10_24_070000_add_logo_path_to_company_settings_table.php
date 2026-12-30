<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('company_settings') && !Schema::hasColumn('company_settings', 'logo_path')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $table->string('logo_path', 255)->nullable()->after('company_tagline');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('company_settings') && Schema::hasColumn('company_settings', 'logo_path')) {
            Schema::table('company_settings', function (Blueprint $table) {
                $table->dropColumn('logo_path');
            });
        }
    }
};

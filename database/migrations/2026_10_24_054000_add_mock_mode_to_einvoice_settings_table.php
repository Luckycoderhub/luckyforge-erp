<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('einvoice_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('einvoice_settings', 'mock_mode')) {
                $table->boolean('mock_mode')->default(false)->after('environment');
            }
        });
    }

    public function down(): void
    {
        Schema::table('einvoice_settings', function (Blueprint $table) {
            if (Schema::hasColumn('einvoice_settings', 'mock_mode')) {
                $table->dropColumn('mock_mode');
            }
        });
    }
};

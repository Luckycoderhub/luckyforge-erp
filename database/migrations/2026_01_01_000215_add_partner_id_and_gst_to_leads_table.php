<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'partner_id')) {
                // Allows linking lead directly to an existing customer
                $table->foreignId('partner_id')->nullable()->after('id')
                    ->constrained('partners')->nullOnDelete();
            }
            if (!Schema::hasColumn('leads', 'gstin')) {
                $table->string('gstin', 15)->nullable()->after('company_name');
            }
            if (!Schema::hasColumn('leads', 'address')) {
                $table->string('address', 255)->nullable()->after('state');
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'partner_id')) {
                $table->dropForeign(['partner_id']);
                $table->dropColumn('partner_id');
            }
            if (Schema::hasColumn('leads', 'gstin')) {
                $table->dropColumn('gstin');
            }
            if (Schema::hasColumn('leads', 'address')) {
                $table->dropColumn('address');
            }
        });
    }
};

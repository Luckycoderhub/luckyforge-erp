<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->foreignId('customer_equipment_id')->nullable()->after('customer_id')->constrained('customer_equipment')->nullOnDelete();
            $table->longText('customer_signature')->nullable()->after('resolution_summary');
            $table->string('signed_by_name', 128)->nullable()->after('customer_signature');
            $table->dateTime('signed_at')->nullable()->after('signed_by_name');
            $table->dateTime('travel_started_at')->nullable()->after('dispatched_at');
            $table->dateTime('arrived_at')->nullable()->after('travel_started_at');
            $table->dateTime('work_started_at')->nullable()->after('arrived_at');
        });
    }

    public function down(): void
    {
        Schema::table('service_tickets', function (Blueprint $table) {
            $table->dropForeign(['customer_equipment_id']);
            $table->dropColumn([
                'customer_equipment_id',
                'customer_signature',
                'signed_by_name',
                'signed_at',
                'travel_started_at',
                'arrived_at',
                'work_started_at',
            ]);
        });
    }
};

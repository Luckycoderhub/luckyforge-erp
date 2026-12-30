<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('delivery_notes')) {
            Schema::table('delivery_notes', function (Blueprint $table) {
                if (!Schema::hasColumn('delivery_notes', 'gate_pass_number')) {
                    $table->string('gate_pass_number', 32)->nullable()->unique()->after('status');
                    $table->timestamp('gate_exited_at')->nullable()->after('gate_pass_number');
                    $table->foreignId('gate_guard_id')->nullable()->after('gate_exited_at')
                        ->constrained('users')->nullOnDelete();
                    $afterCol = Schema::hasColumn('delivery_notes', 'vehicle_number') ? 'vehicle_number' : 'gate_guard_id';
                    $table->string('driver_name', 128)->nullable()->after($afterCol);
                    $table->string('driver_phone', 32)->nullable()->after('driver_name');
                    $table->string('container_seal_number', 64)->nullable()->after('driver_phone');
                    $table->text('gate_security_notes')->nullable()->after('container_seal_number');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('delivery_notes') && Schema::hasColumn('delivery_notes', 'gate_pass_number')) {
            Schema::table('delivery_notes', function (Blueprint $table) {
                if (Schema::hasColumn('delivery_notes', 'gate_guard_id')) {
                    $table->dropForeign(['gate_guard_id']);
                }
                $table->dropColumn([
                    'gate_pass_number', 'gate_exited_at', 'gate_guard_id',
                    'driver_name', 'driver_phone', 'container_seal_number', 'gate_security_notes'
                ]);
            });
        }
    }
};

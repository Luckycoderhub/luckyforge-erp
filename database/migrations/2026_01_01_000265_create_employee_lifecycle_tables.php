<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->date('resignation_date')->nullable()->after('status');
            $table->date('last_working_day')->nullable()->after('resignation_date');
            $table->text('exit_reason')->nullable()->after('last_working_day');
            $table->date('rejoined_at')->nullable()->after('exit_reason');
        });

        Schema::create('employee_lifecycle_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('action_by_user_id')->constrained('users')->cascadeOnDelete();
            $table->string('event_type', 32); // 'resigned', 'terminated', 'rejoined', 'promoted'
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->json('meta_data')->nullable();
            $table->timestamps();

            $table->index(['employee_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_lifecycle_logs');
        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn(['resignation_date', 'last_working_day', 'exit_reason', 'rejoined_at']);
        });
    }
};

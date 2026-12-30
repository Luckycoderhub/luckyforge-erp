<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('leads')) {
            Schema::create('leads', function (Blueprint $table) {
                $table->id();
                $table->string('lead_number', 32)->unique(); // e.g. LEAD-202610-001
                $table->string('company_name', 128);
                $table->string('contact_name', 128);
                $table->string('email', 128)->nullable();
                $table->string('phone', 32)->nullable();
                $table->string('city', 64)->nullable();
                $table->string('state', 64)->nullable();
                $table->string('source', 32)->default('direct'); // website, trade_show, cold_call, referral, direct
                $table->string('status', 32)->default('new'); // new, contacted, qualified, proposal_sent, won, lost
                $table->string('priority', 16)->default('medium'); // low, medium, high, urgent
                $table->decimal('estimated_value', 15, 2)->default(0.00);
                $table->unsignedTinyInteger('probability_percent')->default(50);
                $table->date('expected_close_date')->nullable();
                $table->text('notes')->nullable();
                $table->string('lost_reason', 255)->nullable();

                // Ownership & Staff Attribution
                $table->foreignId('created_by_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();

                // Conversion References
                if (Schema::hasTable('partners')) {
                    $table->foreignId('converted_partner_id')->nullable()->constrained('partners')->nullOnDelete();
                } else {
                    $table->unsignedBigInteger('converted_partner_id')->nullable();
                }

                if (Schema::hasTable('sales_orders')) {
                    $table->foreignId('converted_sales_order_id')->nullable()->constrained('sales_orders')->nullOnDelete();
                } else {
                    $table->unsignedBigInteger('converted_sales_order_id')->nullable();
                }

                $table->timestamp('converted_at')->nullable();

                $table->timestamps();

                $table->index(['status', 'assigned_to_id']);
                $table->index('estimated_value');
            });
        }

        if (!Schema::hasTable('lead_activities')) {
            Schema::create('lead_activities', function (Blueprint $table) {
                $table->id();
                $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('activity_type', 32); // call, email, meeting, note, stage_change
                $table->text('description');
                $table->timestamp('scheduled_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};

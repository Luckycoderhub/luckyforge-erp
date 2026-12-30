<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Shift Timings Master
        if (!Schema::hasTable('hrms_shifts')) {
            Schema::create('hrms_shifts', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64); // e.g. General Day Shift, Night Shift
                $table->string('code', 16)->unique();
                $table->time('start_time'); // e.g. 09:00:00
                $table->time('end_time');   // e.g. 18:00:00
                $table->unsignedSmallInteger('grace_period_minutes')->default(15);
                $table->decimal('half_day_hours', 4, 1)->default(4.5);
                $table->decimal('full_day_hours', 4, 1)->default(8.5);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 2. Geofenced Work Locations
        if (!Schema::hasTable('hrms_geofences')) {
            Schema::create('hrms_geofences', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64); // e.g. Main Plant & Warehouse, Corporate Office
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->unsignedInteger('radius_meters')->default(200); // 200m allowance
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 3. Extend Designations with Base Salary Template
        Schema::table('designations', function (Blueprint $table) {
            if (!Schema::hasColumn('designations', 'default_monthly_salary')) {
                $table->decimal('default_monthly_salary', 12, 2)->default(25000.00)->after('description');
            }
        });

        // 4. Extend Attendance with GPS Telemetry & Shift Reference
        Schema::table('attendances', function (Blueprint $table) {
            if (!Schema::hasColumn('attendances', 'shift_id')) {
                $table->foreignId('shift_id')->nullable()->after('employee_id')->constrained('hrms_shifts')->nullOnDelete();
            }
            if (!Schema::hasColumn('attendances', 'check_in_lat')) {
                $table->decimal('check_in_lat', 10, 7)->nullable()->after('ip_address');
            }
            if (!Schema::hasColumn('attendances', 'check_in_lng')) {
                $table->decimal('check_in_lng', 10, 7)->nullable()->after('check_in_lat');
            }
            if (!Schema::hasColumn('attendances', 'is_geofence_verified')) {
                $table->boolean('is_geofence_verified')->default(false)->after('check_in_lng');
            }
        });

        // 5. Employee Disciplinary Fines & Deductions
        if (!Schema::hasTable('hrms_fines')) {
            Schema::create('hrms_fines', function (Blueprint $table) {
                $table->id();
                $table->string('fine_number', 32)->unique(); // FN-2026-0001
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->foreignId('issued_by_id')->constrained('users')->cascadeOnDelete();
                $table->string('reason_title', 128); // e.g. Equipment Damage, Safety Gear Non-Compliance
                $table->text('description')->nullable();
                $table->decimal('amount', 10, 2);
                $table->date('incident_date');
                $table->year('deduct_year');
                $table->unsignedTinyInteger('deduct_month');
                $table->enum('status', ['pending', 'applied', 'waived'])->default('pending');
                $table->timestamps();

                $table->index(['employee_id', 'deduct_year', 'deduct_month']);
            });
        }

        // 6. Confidential Grievance & Complaint Desk
        if (!Schema::hasTable('hrms_grievances')) {
            Schema::create('hrms_grievances', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_number', 32)->unique(); // GRV-2026-0001
                $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
                $table->string('subject', 160);
                $table->enum('category', ['workplace', 'payroll', 'harassment', 'facilities', 'policy', 'other']);
                $table->text('details');
                $table->boolean('is_confidential')->default(true);
                $table->enum('priority', ['normal', 'urgent'])->default('normal');
                $table->enum('status', ['open', 'in_review', 'resolved', 'closed'])->default('open');
                $table->foreignId('assigned_hr_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_notes')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();

                $table->index(['employee_id', 'status']);
            });
        }

        // 7. Extend Payroll with Disbursement Mode & Fine Tracking
        Schema::table('payrolls', function (Blueprint $table) {
            if (!Schema::hasColumn('payrolls', 'disbursement_mode')) {
                $table->enum('disbursement_mode', ['bank_transfer', 'cash', 'cheque', 'upi'])->default('bank_transfer')->after('status');
            }
            if (!Schema::hasColumn('payrolls', 'loss_of_pay_days')) {
                $table->unsignedSmallInteger('loss_of_pay_days')->default(0)->after('attendance_days');
            }
            if (!Schema::hasColumn('payrolls', 'loss_of_pay_amount')) {
                $table->decimal('loss_of_pay_amount', 12, 2)->default(0.00)->after('loss_of_pay_days');
            }
            if (!Schema::hasColumn('payrolls', 'fines_deduction')) {
                $table->decimal('fines_deduction', 10, 2)->default(0.00)->after('loss_of_pay_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            if (Schema::hasColumn('payrolls', 'fines_deduction')) {
                $table->dropColumn('fines_deduction');
            }
            if (Schema::hasColumn('payrolls', 'loss_of_pay_amount')) {
                $table->dropColumn('loss_of_pay_amount');
            }
            if (Schema::hasColumn('payrolls', 'loss_of_pay_days')) {
                $table->dropColumn('loss_of_pay_days');
            }
            if (Schema::hasColumn('payrolls', 'disbursement_mode')) {
                $table->dropColumn('disbursement_mode');
            }
        });

        Schema::dropIfExists('hrms_grievances');
        Schema::dropIfExists('hrms_fines');

        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasColumn('attendances', 'shift_id')) {
                $table->dropForeign(['shift_id']);
                $table->dropColumn(['shift_id', 'check_in_lat', 'check_in_lng', 'is_geofence_verified']);
            }
        });

        Schema::table('designations', function (Blueprint $table) {
            if (Schema::hasColumn('designations', 'default_monthly_salary')) {
                $table->dropColumn('default_monthly_salary');
            }
        });

        Schema::dropIfExists('hrms_geofences');
        Schema::dropIfExists('hrms_shifts');
    }
};

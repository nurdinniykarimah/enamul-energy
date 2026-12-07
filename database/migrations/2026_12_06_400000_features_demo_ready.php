<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('approval_status', 20)->default('approved')->index();
        });

        Schema::table('work_locations', function (Blueprint $t) {
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('radius_m')->default(200);
        });

        Schema::table('schedules', function (Blueprint $t) {
            $t->unsignedInteger('break_minutes')->default(0);
        });

        Schema::table('attendances', function (Blueprint $t) {
            foreach (['in', 'out'] as $p) {
                $t->decimal("{$p}_lat", 10, 7)->nullable();
                $t->decimal("{$p}_lng", 10, 7)->nullable();
                $t->unsignedInteger("{$p}_accuracy")->nullable();
                $t->unsignedInteger("{$p}_distance")->nullable();
                $t->string("{$p}_geo", 20)->nullable();
            }
            $t->unsignedInteger('early_leave_minutes')->default(0);
            $t->string('early_leave_reason', 500)->nullable();
            $t->string('exception_reason', 500)->nullable();
            $t->string('review_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
        });

        Schema::table('attendance_corrections', function (Blueprint $t) {
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->dateTime('original_check_in')->nullable();
            $t->dateTime('original_check_out')->nullable();
            $t->string('leader_note', 500)->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->string('attachment')->nullable();
        });

        Schema::table('leave_requests', function (Blueprint $t) {
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->string('leader_note', 500)->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->string('attachment')->nullable();
        });

        Schema::table('replacements', function (Blueprint $t) {
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
        });

        Schema::table('overtimes', function (Blueprint $t) {
            $t->string('leader_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->dateTime('accepted_at')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->dateTime('approved_at')->nullable();
            $t->time('actual_start')->nullable();
            $t->time('actual_end')->nullable();
            $t->unsignedInteger('actual_break_minutes')->default(0);
            $t->string('decision_note', 500)->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->dateTime('verified_at')->nullable();
        });

        Schema::table('backup_assignments', function (Blueprint $t) {
            $t->string('leader_note', 500)->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->dateTime('reviewed_at')->nullable();
            $t->string('reason', 500)->nullable();
            $t->unsignedBigInteger('requested_by')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->string('decision_note', 500)->nullable();
            $t->string('attachment')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('shift_templates', function (Blueprint $t) {
            $t->id();
            $t->string('name', 30)->unique();
            $t->time('start_time');
            $t->time('end_time');
            $t->unsignedInteger('break_minutes')->default(0);
            $t->timestamps();
        });

        Schema::create('app_notifications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('title', 120);
            $t->string('body', 300)->nullable();
            $t->string('url', 200)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('transport_rates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('work_location_id')->unique()->constrained();
            $t->decimal('amount', 14, 2);
            $t->date('effective_from');
            $t->unsignedBigInteger('updated_by')->nullable();
            $t->timestamps();
        });

        Schema::create('salary_profiles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('employee_id')->constrained();
            $t->decimal('base_salary', 14, 2);
            $t->decimal('fixed_allowance', 14, 2)->default(0);
            $t->decimal('variable_allowance', 14, 2)->default(0);
            $t->unsignedTinyInteger('work_pattern')->default(5);
            $t->date('effective_from');
            $t->date('effective_to')->nullable();
            $t->string('note', 200)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['employee_id', 'effective_from']);
        });

        Schema::create('payroll_periods', function (Blueprint $t) {
            $t->id();
            $t->unsignedSmallInteger('year');
            $t->unsignedTinyInteger('month');
            $t->string('status', 20)->default('draft');
            $t->dateTime('calculated_at')->nullable();
            $t->dateTime('submitted_at')->nullable();
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->dateTime('approved_at')->nullable();
            $t->date('paid_at')->nullable();
            $t->string('payment_ref', 60)->nullable();
            $t->dateTime('locked_at')->nullable();
            $t->string('reopen_reason', 500)->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->unique(['year', 'month']);
        });

        Schema::create('payroll_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payroll_period_id')->constrained()->cascadeOnDelete();
            $t->foreignId('employee_id')->constrained();
            $t->unsignedTinyInteger('work_pattern')->default(5);
            $t->decimal('fixed_monthly', 14, 2)->default(0);
            $t->decimal('base_amount', 14, 2)->default(0);
            $t->decimal('variable_allowance', 14, 2)->default(0);
            $t->decimal('overtime_amount', 14, 2)->default(0);
            $t->decimal('transport_amount', 14, 2)->default(0);
            $t->decimal('absence_deduction', 14, 2)->default(0);
            $t->decimal('permission_deduction', 14, 2)->default(0);
            $t->decimal('late_deduction', 14, 2)->default(0);
            $t->decimal('early_deduction', 14, 2)->default(0);
            $t->decimal('manual_deduction', 14, 2)->default(0);
            $t->string('manual_note', 200)->nullable();
            $t->decimal('gross', 14, 2)->default(0);
            $t->decimal('total_deduction', 14, 2)->default(0);
            $t->decimal('net', 14, 2)->default(0);
            $t->text('details')->nullable();
            $t->text('warnings')->nullable();
            $t->timestamps();
            $t->unique(['payroll_period_id', 'employee_id']);
        });

        // Selaraskan status lama dengan alur persetujuan v1.1.
        DB::table('attendance_corrections')->where('status', 'diajukan')->update(['status' => 'menunggu_supervisor']);
        DB::table('leave_requests')->where('status', 'diajukan')->update(['status' => 'menunggu_supervisor']);
        DB::table('leave_requests')->where('category', 'izin')->update(['category' => 'izin_pribadi']);
        DB::table('overtimes')->where('status', 'diajukan')->update(['status' => 'menunggu_supervisor']);
        DB::table('backup_assignments')->where('status', 'diajukan')->update(['status' => 'menunggu_supervisor']);
    }

    public function down(): void
    {
        foreach (['payroll_items', 'payroll_periods', 'salary_profiles', 'transport_rates', 'app_notifications', 'shift_templates', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

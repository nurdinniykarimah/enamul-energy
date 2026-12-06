<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('type', 50);
            $table->string('address', 500)->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('work_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained();
            $table->string('code', 20)->unique();
            $table->string('name', 150);
            $table->string('address', 500)->nullable();
            $table->string('contact_name', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('work_location_id')->constrained();
            $table->foreignId('leader_id')->nullable()->constrained('employees');
            $table->foreignId('supervisor_id')->nullable()->constrained('employees');
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('aktif');
            $table->timestamps();
        });

        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('work_location_id')->constrained();
            $table->date('work_date')->index();
            $table->string('shift_name', 30);
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
            $table->unique(['employee_id', 'work_date', 'start_time']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->unique()->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->unsignedInteger('late_minutes')->default(0);
            $table->string('status', 20);
            $table->string('verification_status', 20)->default('menunggu');
            $table->timestamps();
        });

        Schema::create('attendance_corrections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained();
            $table->time('requested_check_in')->nullable();
            $table->time('requested_check_out')->nullable();
            $table->string('reason', 500);
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
        });

        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('category', 20);
            $table->string('reason', 500);
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
        });

        Schema::create('replacements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('replacement_employee_id')->constrained('employees');
            $table->foreignId('work_location_id')->constrained();
            $table->foreignId('leave_request_id')->nullable()->constrained();
            $table->date('work_date');
            $table->string('reason', 500);
            $table->string('verification_status', 20)->default('menunggu');
            $table->timestamps();
        });

        Schema::create('overtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('work_location_id')->constrained();
            $table->date('work_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason', 500);
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
        });

        Schema::create('backup_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('from_location_id')->constrained('work_locations');
            $table->foreignId('to_location_id')->constrained('work_locations');
            $table->date('work_date');
            $table->string('status', 20)->default('diajukan');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['backup_assignments', 'overtimes', 'replacements', 'leave_requests', 'attendance_corrections', 'attendances', 'schedules', 'assignments', 'work_locations', 'clients'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

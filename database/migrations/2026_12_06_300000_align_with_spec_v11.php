<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->string('employment_status', 20)->default('active')->index();
            $table->date('status_effective_date')->nullable();
        });

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->string('reason', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
        });

        DB::table('employees')->where('is_active', false)
            ->update(['employment_status' => 'inactive', 'status_effective_date' => today()->toDateString()]);

        // Ubah ID lama ke format EE-YYYY-NNNN. ID lama tetap tercatat di audit log.
        $last = [];
        $employees = DB::table('employees')->orderBy('join_date')->orderBy('id')->get(['id', 'employee_code', 'join_date']);

        foreach ($employees as $employee) {
            if (preg_match('/^EE-\d{4}-\d{4}$/', $employee->employee_code)) {
                continue;
            }

            $year = substr($employee->join_date, 0, 4);
            $last[$year] ??= (int) substr((string) DB::table('employees')->where('employee_code', 'like', "EE-$year-%")->max('employee_code'), -4);
            $code = sprintf('EE-%s-%04d', $year, ++$last[$year]);

            DB::table('employees')->where('id', $employee->id)->update(['employee_code' => $code]);
            DB::table('audit_logs')->insert([
                'action' => 'Ubah format ID karyawan',
                'entity' => 'employees',
                'entity_id' => $employee->id,
                'before' => json_encode(['employee_code' => $employee->employee_code]),
                'after' => json_encode(['employee_code' => $code]),
                'created_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('must_change_password'));
        Schema::table('employees', function (Blueprint $table) {
            $table->dropIndex(['employment_status']);
            $table->dropColumn(['employment_status', 'status_effective_date']);
        });
        Schema::table('audit_logs', fn (Blueprint $table) => $table->dropColumn(['reason', 'ip_address']));
    }
};

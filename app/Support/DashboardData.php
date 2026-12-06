<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardData
{
    public static function for(User $user): array
    {
        $ids = Scope::employeeIds($user);
        $self = $user->employee?->id ?? 0;
        $today = today()->toDateString();

        $scoped = fn (string $table, string $column = 'employee_id') => Scope::limit(DB::table($table), $column, $ids);
        $attendance = fn (string $date) => Scope::limit(
            DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')->where('s.work_date', $date), 'a.employee_id', $ids
        );
        $present = fn () => $attendance($today)->where('a.status', 'hadir')->count();
        $late = fn () => $attendance($today)->where('a.late_minutes', '>', 0)->count();
        $notYet = fn () => Scope::limit(DB::table('schedules as s'), 's.employee_id', $ids)
            ->leftJoin('attendances as a', 'a.schedule_id', '=', 's.id')
            ->where('s.work_date', $today)->where('s.start_time', '<=', now()->format('H:i:s'))->whereNull('a.id')->count();
        $activeEmployees = fn () => DB::table('employees')->where('is_active', true)->count();
        $activeLocations = fn () => DB::table('work_locations')->where('is_active', true)->count();

        $values = match ($user->role) {
            Role::Direktur => [
                'Karyawan Aktif' => $activeEmployees(), 'Hadir Hari Ini' => $present(),
                'Lokasi Aktif' => $activeLocations(), 'Status Payroll' => 'Belum ada',
            ],
            Role::Admin => [
                'Karyawan Aktif' => $activeEmployees(), 'Klien Aktif' => DB::table('clients')->where('is_active', true)->count(),
                'Lokasi Aktif' => $activeLocations(), 'Jadwal Hari Ini' => DB::table('schedules')->where('work_date', $today)->count(),
            ],
            Role::Keuangan => [
                'Status Payroll' => 'Belum ada',
                'Absensi Terverifikasi' => DB::table('attendances')->where('verification_status', 'terverifikasi')->count(),
                'Lembur Disetujui' => DB::table('overtimes')->where('status', 'disetujui')->count(),
                'Transport Back-up' => DB::table('backup_assignments')->where('status', 'terverifikasi')->count(),
            ],
            Role::Supervisor => [
                'Hadir Hari Ini' => $present(), 'Belum Check-in' => $notYet(), 'Terlambat' => $late(),
                'Koreksi Menunggu' => Scope::limit(DB::table('attendance_corrections as c')->join('attendances as a', 'a.id', '=', 'c.attendance_id'), 'a.employee_id', $ids)
                    ->where('c.status', 'diajukan')->count(),
            ],
            Role::Leader => [
                'Anggota Tim' => count(array_diff($ids, [$self])), 'Hadir Hari Ini' => $present(),
                'Belum Check-in' => $notYet(), 'Terlambat' => $late(),
            ],
            Role::Karyawan => self::personal($self, $today) + [
                'Pengajuan Menunggu' => $scoped('leave_requests')->where('status', 'diajukan')->count(),
            ],
        };

        // Keuangan belum punya grafik karena data gaji belum ada.
        $chart = [];

        if ($user->role !== Role::Keuangan) {
            for ($i = 6; $i >= 0; $i--) {
                $day = today()->subDays($i);
                $chart[$day->format('d/m')] = $attendance($day->toDateString())->where('a.status', 'hadir')->count();
            }
        }

        return compact('values', 'chart');
    }

    private static function personal(int $self, string $today): array
    {
        $status = DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->where('a.employee_id', $self)->where('s.work_date', $today)->value('a.status');

        $next = DB::table('schedules')->where('employee_id', $self)->where('work_date', '>', $today)->orderBy('work_date')->first();

        return [
            'Status Hari Ini' => $status ? ucfirst($status) : 'Belum absen',
            'Jadwal Berikutnya' => $next ? Carbon::parse($next->work_date)->format('d/m').' '.substr($next->start_time, 0, 5) : '-',
            'Hadir Bulan Ini' => DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')
                ->where('a.employee_id', $self)->where('a.status', 'hadir')
                ->whereBetween('s.work_date', [today()->startOfMonth()->toDateString(), $today])->count(),
        ];
    }
}

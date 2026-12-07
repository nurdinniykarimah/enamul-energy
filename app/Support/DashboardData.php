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
        // Komisaris hanya menerima angka agregat seluruh perusahaan.
        $ids = $user->role === Role::Komisaris ? null : Scope::employeeIds($user);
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
                'Lokasi Aktif' => $activeLocations(), 'Status Payroll' => self::payrollStatus(),
            ],
            Role::Komisaris => [
                'Karyawan Aktif' => $activeEmployees(), 'Klien Aktif' => DB::table('clients')->where('is_active', true)->count(),
                'Lokasi Aktif' => $activeLocations(), 'Hadir Hari Ini' => $present(),
            ],
            Role::Admin => [
                'Karyawan Aktif' => $activeEmployees(), 'Klien Aktif' => DB::table('clients')->where('is_active', true)->count(),
                'Lokasi Aktif' => $activeLocations(), 'Jadwal Hari Ini' => DB::table('schedules')->where('work_date', $today)->count(),
            ],
            Role::Keuangan => [
                'Status Payroll' => self::payrollStatus(),
                'Absensi Terverifikasi' => DB::table('attendances')->where('verification_status', 'terverifikasi')->count(),
                'Lembur Disetujui' => DB::table('overtimes')->where('status', 'disetujui')->count(),
                'Transport Back-up' => DB::table('backup_assignments')->where('status', 'terverifikasi')->count(),
            ],
            Role::Supervisor => [
                'Hadir Hari Ini' => $present(), 'Belum Check-in' => $notYet(), 'Terlambat' => $late(),
                'Koreksi Menunggu' => Scope::limit(DB::table('attendance_corrections as c')->join('attendances as a', 'a.id', '=', 'c.attendance_id'), 'a.employee_id', $ids)
                    ->where('c.status', 'like', 'menunggu_%')->count(),
            ],
            Role::Leader => [
                'Anggota Tim' => count(array_diff($ids, [$self])), 'Hadir Hari Ini' => $present(),
                'Belum Check-in' => $notYet(), 'Terlambat' => $late(),
            ],
            Role::Karyawan => self::personal($self, $today) + [
                'Pengajuan Menunggu' => $scoped('leave_requests')->where('status', 'like', 'menunggu_%')->count(),
            ],
        };

        $personal = in_array($user->role, [Role::Karyawan, Role::Leader], true);
        $aggregate = in_array($user->role, [Role::Komisaris, Role::Keuangan], true);
        $days = $user->role === Role::Karyawan ? 30 : ($aggregate ? 30 : 14);
        $from = today()->subDays($days - 1);
        $streakDates = Streak::dates($from, today());

        if ($aggregate) {
            $streakRows = Streak::aggregate(null, $from, today());
            $streakTitle = "Streak kehadiran perusahaan, $days hari terakhir (ringkasan agregat)";
        } elseif ($user->role === Role::Karyawan) {
            $streakRows = $self ? Streak::rows([$self], $from, today()) : [];
            $streakTitle = "Streak kehadiran Anda, $days hari terakhir";
        } else {
            $streakRows = array_slice(Streak::rows($ids, $from, today()), 0, 30);
            $streakTitle = "Streak kehadiran tim, $days hari terakhir";
        }

        $myStreak = $user->role === Role::Leader && $self ? Streak::rows([$self], today()->subDays(29), today()) : [];
        $myStreakDates = Streak::dates(today()->subDays(29), today());
        $todo = self::todo($user, $ids);

        return compact('values', 'streakRows', 'streakDates', 'streakTitle', 'myStreak', 'myStreakDates', 'todo');
    }

    private static function payrollStatus(): string
    {
        $p = DB::table('payroll_periods')->orderByDesc('year')->orderByDesc('month')->first();

        return $p ? Payroll::monthName($p->month).': '.Labels::status($p->status) : 'Belum ada';
    }

    /** Daftar tindakan yang menunggu pengguna: [teks, jumlah, rute]. */
    private static function todo(User $user, ?array $ids): array
    {
        $list = [];
        $self = $user->employee?->id ?? 0;
        $lim = fn ($q, $col) => Scope::limit($q, $col, $ids);
        $add = function (string $text, int $n, string $route) use (&$list) {
            if ($n > 0) {
                $list[] = [$text, $n, $route];
            }
        };
        $role = $user->role;

        if ($role === Role::Leader) {
            $add('Pengajuan menunggu rekomendasi Anda', $lim(DB::table('leave_requests'), 'employee_id')->where('status', 'menunggu_leader')->where('employee_id', '!=', $self)->count()
                + $lim(DB::table('attendance_corrections as c')->join('attendances as a', 'a.id', '=', 'c.attendance_id'), 'a.employee_id')->where('c.status', 'menunggu_leader')->where('a.employee_id', '!=', $self)->count(), 'izin');
        }

        if (in_array($role, [Role::Supervisor, Role::Direktur], true)) {
            $add('Absensi menunggu verifikasi', $lim(DB::table('attendances'), 'employee_id')->where('status', 'hadir')->whereIn('verification_status', ['menunggu', 'pengecualian'])->count(), 'pemantauan-absensi');
            $add('Izin menunggu keputusan', $lim(DB::table('leave_requests'), 'employee_id')->where('status', 'menunggu_supervisor')->count(), 'izin');
            $add('Koreksi absensi menunggu keputusan', $lim(DB::table('attendance_corrections as c')->join('attendances as a', 'a.id', '=', 'c.attendance_id'), 'a.employee_id')->where('c.status', 'menunggu_supervisor')->count(), 'koreksi-absensi');
            $add('Lembur menunggu tindakan', $lim(DB::table('overtimes'), 'employee_id')->whereIn('status', ['menunggu_supervisor', 'menunggu_verifikasi'])->count(), 'lembur');
            $add('Transport back-up menunggu tindakan', $lim(DB::table('backup_assignments'), 'employee_id')->whereIn('status', ['menunggu_supervisor', 'disetujui'])->count(), 'transport-backup');
            $add('Usulan pengganti menunggu', $lim(DB::table('replacements'), 'employee_id')->where('verification_status', 'menunggu')->count(), 'pengganti');
        }

        if ($role === Role::Direktur) {
            $add('Penggajian menunggu persetujuan', DB::table('payroll_periods')->where('status', 'review')->count(), 'penggajian');
        }

        if ($role === Role::Admin) {
            $add('Pendaftaran akun menunggu persetujuan', DB::table('users')->where('approval_status', 'pending')->count(), 'pengguna');
            $add('Lokasi belum memiliki koordinat GPS', DB::table('work_locations')->where('is_active', true)->whereNull('latitude')->count(), 'lokasi');
        }

        if ($role === Role::Keuangan) {
            $add('Karyawan belum memiliki profil gaji', DB::table('employees as e')->where('e.is_active', true)->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('salary_profiles as p')->whereColumn('p.employee_id', 'e.id'))->count(), 'profil-gaji');
            $add('Lokasi belum memiliki tarif transport', DB::table('work_locations as l')->where('l.is_active', true)->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('transport_rates as r')->whereColumn('r.work_location_id', 'l.id'))->count(), 'aturan-gaji');
            $add('Periode gaji menunggu dihitung/dibayar', DB::table('payroll_periods')->whereIn('status', ['draft', 'calculated', 'approved', 'reopened'])->count(), 'penggajian');
        }

        if (in_array($role, [Role::Karyawan, Role::Leader], true) && $self) {
            if (BuktiKerja::enabled() && ($act = BuktiKerja::active($self))) {
                $slot = BuktiKerja::currentIndex($act);
                $add('Foto bukti pengerjaan jam ini belum diunggah', $slot !== null && (BuktiKerja::counts($act->id)[$slot] ?? 0) === 0 ? 1 : 0, 'bukti-kerja');
            }

            $add('Lembur menunggu persetujuan Anda', DB::table('overtimes')->where('employee_id', $self)->where('status', 'menunggu_karyawan')->count(), 'lembur');
            $add('Lembur menunggu pencatatan jam aktual', DB::table('overtimes')->where('employee_id', $self)->where('status', 'disetujui')->count(), 'lembur');
        }

        return $list;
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

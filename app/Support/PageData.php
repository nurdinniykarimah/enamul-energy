<?php

namespace App\Support;

use App\Models\User;
use Carbon\Carbon;
use App\Enums\Role;
use Illuminate\Support\Facades\DB;

/** Query tabel untuk tiap halaman daftar, sudah dibatasi sesuai pengguna. */
class PageData
{
    public static function for(string $slug, User $user): ?array
    {
        $ids = Scope::employeeIds($user);
        $locations = Scope::locationIds($user);
        $self = $user->employee?->id ?? 0;

        $date = fn ($value) => $value ? Carbon::parse($value)->format('d/m/Y') : '-';
        $time = fn ($value) => $value ? substr($value, 0, 5) : '-';
        $clock = fn ($value) => $value ? Carbon::parse($value)->format('H:i') : '-';
        $label = fn ($value) => ucfirst((string) $value);
        $late = fn ($minutes) => $minutes ? "$minutes menit" : '-';

        // Setiap definisi: query, kolom pencarian, kolom filter tanggal, dan pembentuk baris.
        $define = fn ($query, array $search, ?string $dateColumn, callable $row) => compact('query', 'search', 'dateColumn', 'row');

        // Dasar query tabel yang punya relasi karyawan.
        $withEmployee = fn (string $table) => Scope::limit(
            DB::table("$table as t")->join('employees as e', 'e.id', '=', 't.employee_id'), 't.employee_id', $ids
        );

        switch ($slug) {
            case 'klien':
                $query = DB::table('clients as c')->orderBy('c.code');

                if ($locations !== null) {
                    $query->whereIn('c.id', DB::table('work_locations')->whereIn('id', $locations)->pluck('client_id'));
                }

                return $define($query, ['c.code', 'c.name', 'c.type'], null, fn ($r) => [
                    $r->code, $r->name, $r->type, $r->contact_name, $r->contact_phone, $r->is_active ? 'Aktif' : 'Nonaktif',
                ]);

            case 'lokasi':
                $query = Scope::limit(DB::table('work_locations as l'), 'l.id', $locations)
                    ->join('clients as c', 'c.id', '=', 'l.client_id')
                    ->select('l.*', 'c.name as client')->orderBy('l.code');

                return $define($query, ['l.code', 'l.name', 'c.name'], null, fn ($r) => [
                    $r->code, $r->name, $r->client, $r->address, $r->contact_name,
                    $r->latitude !== null ? round($r->latitude, 5).', '.round($r->longitude, 5).' ('.$r->radius_m.' m)' : 'Belum diatur', $r->is_active ? 'Aktif' : 'Nonaktif',
                ]);

            case 'penempatan':
                $query = $withEmployee('assignments')
                    ->join('work_locations as l', 'l.id', '=', 't.work_location_id')
                    ->join('clients as c', 'c.id', '=', 'l.client_id')
                    ->leftJoin('employees as ld', 'ld.id', '=', 't.leader_id')
                    ->leftJoin('employees as sv', 'sv.id', '=', 't.supervisor_id')
                    ->select('t.*', 'e.name as employee', 'l.name as location', 'c.name as client', 'ld.name as leader', 'sv.name as supervisor')
                    ->orderBy('l.name')->orderBy('e.name');

                return $define($query, ['e.name', 'l.name', 'c.name'], null, fn ($r) => [
                    $r->employee, $r->client, $r->location, $r->leader ?? '-', $r->supervisor ?? '-',
                    $date($r->start_date), $date($r->end_date), $label($r->status),
                ]);

            case 'jadwal':
            case 'jadwal-saya':
                $query = DB::table('schedules as t')
                    ->join('employees as e', 'e.id', '=', 't.employee_id')
                    ->join('work_locations as l', 'l.id', '=', 't.work_location_id')
                    ->select('t.*', 'e.name as employee', 'l.name as location');

                if ($slug === 'jadwal-saya') {
                    $query->where('t.employee_id', $self)->where('t.work_date', '>=', today()->toDateString())->orderBy('t.work_date');

                    return $define($query, ['l.name', 't.shift_name'], 't.work_date', fn ($r) => [
                        $date($r->work_date), $r->location, $r->shift_name, $time($r->start_time), $time($r->end_time),
                    ]);
                }

                Scope::limit($query, 't.employee_id', $ids)->orderByDesc('t.work_date')->orderBy('t.start_time')->orderBy('e.name');

                return $define($query, ['e.name', 'l.name', 't.shift_name'], 't.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $r->location, $r->shift_name, $time($r->start_time), $time($r->end_time),
                ]);

            case 'pemantauan-absensi':
            case 'absensi-saya':
                $query = DB::table('attendances as t')
                    ->join('employees as e', 'e.id', '=', 't.employee_id')
                    ->join('schedules as s', 's.id', '=', 't.schedule_id')
                    ->join('work_locations as l', 'l.id', '=', 's.work_location_id')
                    ->select('t.*', 'e.name as employee', 's.work_date', 's.shift_name', 'l.name as location')
                    ->orderByDesc('s.work_date')->orderBy('e.name');

                if ($slug === 'absensi-saya') {
                    $query->where('t.employee_id', $self);

                    return $define($query, ['l.name', 't.status'], 's.work_date', fn ($r) => [
                        $date($r->work_date), $r->location, $r->shift_name, $clock($r->check_in_at), $clock($r->check_out_at),
                        $late($r->late_minutes), Attendance::geoLabel($r->in_geo), $r->status === 'hadir' ? Labels::status($r->verification_status) : Labels::status($r->status),
                    ]);
                }

                Scope::limit($query, 't.employee_id', $ids);

                return $define($query, ['e.name', 'l.name', 't.status'], 's.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $r->location, $r->shift_name, $clock($r->check_in_at), $clock($r->check_out_at),
                    $r->status === 'hadir' ? $late($r->late_minutes) : Labels::status($r->status), Attendance::geoLabel($r->in_geo), Labels::status($r->verification_status),
                ]);

            case 'koreksi-absensi':
                $query = Scope::limit(DB::table('attendance_corrections as t')
                    ->join('attendances as a', 'a.id', '=', 't.attendance_id')
                    ->join('schedules as s', 's.id', '=', 'a.schedule_id')
                    ->join('employees as e', 'e.id', '=', 'a.employee_id'), 'a.employee_id', $ids)
                    ->select('t.*', 'e.name as employee', 's.work_date')->orderByDesc('s.work_date')->orderBy('t.id');

                return $define($query, ['e.name', 't.reason', 't.status'], 's.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $time($r->requested_check_in), $time($r->requested_check_out), $r->reason, Labels::status($r->status),
                ]);

            case 'izin':
                $query = $withEmployee('leave_requests')
                    ->leftJoin('replacements as rp', 'rp.leave_request_id', '=', 't.id')
                    ->leftJoin('employees as p', 'p.id', '=', 'rp.replacement_employee_id')
                    ->select('t.*', 'e.name as employee', 'p.name as substitute')->orderByDesc('t.start_date')->orderBy('t.id');

                return $define($query, ['e.name', 't.category', 't.status'], 't.start_date', fn ($r) => [
                    $r->employee, $date($r->start_date), $date($r->end_date), Labels::category($r->category), $r->substitute ?? '-', Labels::status($r->status),
                ]);

            case 'pengganti':
                $query = $withEmployee('replacements')
                    ->join('employees as p', 'p.id', '=', 't.replacement_employee_id')
                    ->join('work_locations as l', 'l.id', '=', 't.work_location_id')
                    ->select('t.*', 'e.name as employee', 'p.name as substitute', 'l.name as location')->orderByDesc('t.work_date')->orderBy('t.id');

                return $define($query, ['e.name', 'p.name', 'l.name'], 't.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $r->substitute, $r->location, $r->reason, Labels::status($r->verification_status),
                ]);

            case 'lembur':
                $query = $withEmployee('overtimes')
                    ->join('work_locations as l', 'l.id', '=', 't.work_location_id')
                    ->select('t.*', 'e.name as employee', 'l.name as location')->orderByDesc('t.work_date')->orderBy('t.id');

                return $define($query, ['e.name', 'l.name', 't.status'], 't.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $r->location, $time($r->start_time), $time($r->end_time),
                    $r->actual_start ? 'Aktual '.$time($r->actual_start).'-'.$time($r->actual_end) : (int) abs(Carbon::parse($r->start_time)->diffInMinutes(Carbon::parse($r->end_time))).' menit', Labels::status($r->status),
                ]);

            case 'transport-backup':
                $query = $withEmployee('backup_assignments')
                    ->join('work_locations as a', 'a.id', '=', 't.from_location_id')
                    ->join('work_locations as b', 'b.id', '=', 't.to_location_id')
                    ->leftJoin('transport_rates as tr', 'tr.work_location_id', '=', 't.to_location_id')
                    ->select('t.*', 'e.name as employee', 'a.name as origin', 'b.name as target', 'tr.amount as rate')->orderByDesc('t.work_date')->orderBy('t.id');

                return $define($query, ['e.name', 'a.name', 'b.name'], 't.work_date', fn ($r) => [
                    $date($r->work_date), $r->employee, $r->origin, $r->target, in_array($user->role, [Role::Keuangan, Role::Direktur, Role::Admin], true) ? ($r->rate !== null ? Labels::rupiah($r->rate) : 'Belum diatur') : '-', Labels::status($r->status),
                ]);
        }

        return null;
    }
}

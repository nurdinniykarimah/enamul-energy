<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Streak kehadiran. Kode hari:
 * hadir (hijau), izin (kuning: izin/sakit/cuti), absen (merah: tanpa keterangan),
 * belum (jadwal belum selesai), libur (tidak ada jadwal).
 */
class Streak
{
    public static function dates(Carbon $from, Carbon $to): array
    {
        $dates = [];

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $dates[] = $d->toDateString();
        }

        return $dates;
    }

    /** Satu baris per karyawan yang punya jadwal pada rentang. */
    public static function rows(?array $employeeIds, Carbon $from, Carbon $to): array
    {
        [$schedules, $leaves] = self::load($employeeIds, $from, $to);
        $names = DB::table('employees')->whereIn('id', $schedules->pluck('employee_id')->unique())->pluck('name', 'id');
        $rows = [];

        foreach ($schedules->groupBy('employee_id') as $employeeId => $items) {
            $days = [];

            foreach ($items as $s) {
                [$code, $tip] = self::code($s, $leaves->get($employeeId, collect()));
                $days[$s->work_date] = ['code' => $code, 'tip' => Carbon::parse($s->work_date)->format('d/m').': '.$tip];
            }

            $rows[] = ['name' => $names[$employeeId] ?? '-', 'days' => $days];
        }

        usort($rows, fn ($a, $b) => strcmp($a['name'], $b['name']));

        return $rows;
    }

    /** Satu baris gabungan (untuk peran yang tidak boleh melihat data individual). */
    public static function aggregate(?array $employeeIds, Carbon $from, Carbon $to): array
    {
        [$schedules, $leaves] = self::load($employeeIds, $from, $to);
        $days = [];

        foreach ($schedules->groupBy('work_date') as $date => $items) {
            $codes = $items->map(fn ($s) => self::code($s, $leaves->get($s->employee_id, collect()))[0]);
            $count = fn (string $c) => $codes->filter(fn ($x) => $x === $c)->count();
            $code = $count('absen') > 0 ? 'absen' : ($count('izin') > 0 ? 'izin' : ($count('hadir') > 0 ? 'hadir' : 'belum'));

            $days[$date] = ['code' => $code, 'tip' => Carbon::parse($date)->format('d/m').": hadir {$count('hadir')}, izin/sakit {$count('izin')}, tanpa keterangan {$count('absen')}"];
        }

        return [['name' => 'Seluruh perusahaan', 'days' => $days]];
    }

    private static function load(?array $ids, Carbon $from, Carbon $to): array
    {
        $schedules = DB::table('schedules as s')
            ->leftJoin('attendances as a', 'a.schedule_id', '=', 's.id')
            ->whereBetween('s.work_date', [$from->toDateString(), $to->toDateString()])
            ->when($ids !== null, fn ($q) => $q->whereIn('s.employee_id', $ids))
            ->orderBy('s.work_date')
            ->get(['s.employee_id', 's.work_date', 's.start_time', 's.end_time', 'a.status', 'a.late_minutes']);

        $leaves = DB::table('leave_requests')->where('status', 'disetujui')
            ->where('start_date', '<=', $to->toDateString())->where('end_date', '>=', $from->toDateString())
            ->when($ids !== null, fn ($q) => $q->whereIn('employee_id', $ids))
            ->get(['employee_id', 'start_date', 'end_date'])->groupBy('employee_id');

        return [$schedules, $leaves];
    }

    private static function code(object $s, $leaves): array
    {
        $date = $s->work_date;

        if ($s->status === 'hadir') {
            return ['hadir', $s->late_minutes > 0 ? "Hadir, terlambat {$s->late_minutes} menit" : 'Hadir tepat waktu'];
        }

        if (in_array($s->status, ['izin', 'sakit'], true) || $leaves->contains(fn ($l) => $l->start_date <= $date && $l->end_date >= $date)) {
            return ['izin', $s->status === 'sakit' ? 'Sakit' : 'Izin/cuti'];
        }

        if ($s->status === 'absen') {
            return ['absen', 'Tanpa keterangan'];
        }

        $end = Carbon::parse("$date {$s->end_time}");

        if ($s->end_time <= $s->start_time) {
            $end->addDay();
        }

        return $end->lt(now()) ? ['absen', 'Tidak ada absensi dan tidak ada keterangan'] : ['belum', 'Belum ada absensi'];
    }
}

<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Foto bukti pengerjaan per jam. Jam ke-N dihitung sejak check-in (server):
 * slot 0 = check-in sampai +1 jam, dst. Foto hanya dapat diunggah untuk slot yang sedang berjalan,
 * selama karyawan sudah check-in dan belum check-out. Fitur ini tidak mempengaruhi gaji.
 */
class BuktiKerja
{
    public const MAX_PER_SLOT = 3;

    public static function enabled(): bool
    {
        return (int) Setting::get('photo_enabled') === 1;
    }

    public static function interval(): int
    {
        return max(15, (int) Setting::get('photo_interval_minutes'));
    }

    /** Absensi aktif karyawan (sudah check-in, belum check-out, dalam 24 jam). */
    public static function active(int $employeeId): ?object
    {
        return DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->where('a.employee_id', $employeeId)->whereNotNull('a.check_in_at')->whereNull('a.check_out_at')
            ->where('a.check_in_at', '>=', now()->subDay())
            ->orderByDesc('a.check_in_at')->first(['a.id', 'a.check_in_at', 'a.check_out_at', 's.work_date', 's.start_time', 's.end_time', 's.shift_name', 'l.name as location']);
    }

    /** Akhir jendela kerja: check-out bila ada, jika tidak jam selesai jadwal. */
    public static function windowEnd(object $a): Carbon
    {
        if ($a->check_out_at) {
            return Carbon::parse($a->check_out_at);
        }

        $start = Carbon::parse($a->work_date.' '.$a->start_time);
        $end = Carbon::parse($a->work_date.' '.$a->end_time);

        return $end->lte($start) ? $end->addDay() : $end;
    }

    /** Jumlah slot penuh yang diharapkan. */
    public static function required(object $a): int
    {
        $minutes = max(0, Carbon::parse($a->check_in_at)->diffInMinutes(self::windowEnd($a), false));

        return intdiv((int) $minutes, self::interval());
    }

    /** Rincian slot: [['index','from','to','count','state' => selesai|berjalan|mendatang]] */
    public static function plan(object $a, array $countsByIndex, ?Carbon $now = null): array
    {
        $now ??= now();
        $in = Carbon::parse($a->check_in_at);
        $end = self::windowEnd($a);
        $step = self::interval();
        $slots = [];

        for ($i = 0; $in->copy()->addMinutes(($i + 1) * $step)->lte($end) || $i === 0 && $in->lt($end); $i++) {
            $from = $in->copy()->addMinutes($i * $step);
            $to = $from->copy()->addMinutes($step);
            $slots[] = [
                'index' => $i, 'from' => $from, 'to' => $to, 'count' => $countsByIndex[$i] ?? 0,
                'state' => $now->gte($to) ? 'selesai' : ($now->gte($from) ? 'berjalan' : 'mendatang'),
            ];

            if ($i > 48) {
                break;
            }
        }

        return $slots;
    }

    public static function currentIndex(object $a, ?Carbon $now = null): ?int
    {
        $now ??= now();
        $in = Carbon::parse($a->check_in_at);

        return $now->lt($in) ? null : intdiv((int) $in->diffInMinutes($now), self::interval());
    }

    /** @return array<int,int> slot => jumlah foto */
    public static function counts(int $attendanceId): array
    {
        return DB::table('work_photos')->where('attendance_id', $attendanceId)->selectRaw('slot_index, count(*) n')->groupBy('slot_index')->pluck('n', 'slot_index')->map(fn ($n) => (int) $n)->all();
    }
}

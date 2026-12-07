<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Aturan absensi (spesifikasi v1.1 bagian A2, A3, A5). */
class Attendance
{
    /** Jadwal kemarin sampai besok (untuk shift lintas tengah malam), lengkap dengan absensinya. */
    public static function slots(int $employeeId): Collection
    {
        $leaves = DB::table('leave_requests')->where('employee_id', $employeeId)->where('status', 'disetujui')->get(['start_date', 'end_date']);

        return DB::table('schedules as s')
            ->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->leftJoin('attendances as a', 'a.schedule_id', '=', 's.id')
            ->where('s.employee_id', $employeeId)
            ->whereBetween('s.work_date', [today()->subDay()->toDateString(), today()->addDay()->toDateString()])
            ->orderBy('s.work_date')->orderBy('s.start_time')
            ->get([
                's.id as schedule_id', 's.work_date', 's.start_time', 's.end_time', 's.shift_name', 'l.name as location',
                'l.latitude', 'l.longitude', 'l.radius_m',
                'a.id as attendance_id', 'a.status', 'a.check_in_at', 'a.check_out_at', 'a.late_minutes', 'a.verification_status',
            ])
            ->map(function ($slot) use ($leaves) {
                $slot->start = Carbon::parse("{$slot->work_date} {$slot->start_time}");
                $slot->end = Carbon::parse("{$slot->work_date} {$slot->end_time}");

                if ($slot->end_time <= $slot->start_time) {
                    $slot->end->addDay();
                }

                $slot->on_leave = $leaves->contains(fn ($l) => $l->start_date <= $slot->work_date && $l->end_date >= $slot->work_date);

                return $slot;
            });
    }

    /** belum_buka | checkin | terlewat | checkout | checkout_lewat | selesai | izin */
    public static function state(object $slot, Carbon $now): string
    {
        if ($slot->on_leave || in_array($slot->status, ['izin', 'sakit'], true)) {
            return 'izin';
        }

        if ($slot->check_out_at) {
            return 'selesai';
        }

        if ($slot->check_in_at) {
            return $now->lte($slot->end->copy()->addMinutes(Setting::int('checkout_close_minutes'))) ? 'checkout' : 'checkout_lewat';
        }

        if ($now->lt($slot->start->copy()->subMinutes(Setting::int('checkin_open_minutes')))) {
            return 'belum_buka';
        }

        return $now->lte($slot->end) ? 'checkin' : 'terlewat';
    }

    public static function stateLabel(string $state): string
    {
        return [
            'belum_buka' => 'Check-in belum dibuka',
            'checkin' => 'Siap check-in',
            'terlewat' => 'Waktu check-in terlewat, ajukan koreksi',
            'checkout' => 'Sudah check-in, siap check-out',
            'checkout_lewat' => 'Batas check-out terlewat, ajukan koreksi',
            'selesai' => 'Selesai',
            'izin' => 'Izin/sakit/cuti',
        ][$state] ?? $state;
    }

    /** @return array{0:string,1:?int} status geofence dan jarak (meter) */
    public static function geo(object $slot, ?float $lat, ?float $lng, ?float $accuracy): array
    {
        if ($slot->latitude === null || $slot->longitude === null) {
            return ['no_location_config', null];
        }

        if ($lat === null || $lng === null) {
            return ['unavailable', null];
        }

        $distance = (int) round(self::distance((float) $slot->latitude, (float) $slot->longitude, $lat, $lng));

        if ($accuracy !== null && $accuracy > Setting::int('max_gps_accuracy_m')) {
            return ['poor_accuracy', $distance];
        }

        return [$distance <= (int) $slot->radius_m ? 'inside' : 'outside', $distance];
    }

    public static function geoMessage(string $geo, ?int $distance, int $radius): string
    {
        return [
            'no_location_config' => 'Lokasi kerja ini belum memiliki koordinat. Absensi dapat dicatat sebagai pengecualian dan menunggu persetujuan Supervisor.',
            'unavailable' => 'Lokasi GPS tidak tersedia atau izin lokasi ditolak. Isi alasan untuk mengajukan pengecualian.',
            'poor_accuracy' => 'Akurasi GPS terlalu rendah. Isi alasan untuk mengajukan pengecualian.',
            'outside' => "Anda berada {$distance} m dari lokasi kerja (batas {$radius} m). Isi alasan untuk mengajukan pengecualian.",
        ][$geo] ?? 'Lokasi tidak valid.';
    }

    public static function geoLabel(?string $geo): string
    {
        return [
            'inside' => 'Dalam radius', 'outside' => 'Di luar radius', 'unavailable' => 'GPS tidak tersedia',
            'poor_accuracy' => 'Akurasi rendah', 'no_location_config' => 'Koordinat lokasi belum diisi',
        ][$geo] ?? '-';
    }

    private static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }
}

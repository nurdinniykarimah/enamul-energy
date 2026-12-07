<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\Attendance;
use App\Support\Scope;
use App\Support\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AbsensiController extends Controller
{
    public function checkIn(Request $request): RedirectResponse
    {
        $in = $this->input($request);
        $employee = $this->employee($request);
        $now = now();

        $slot = Attendance::slots($employee->id)->first(fn ($s) => Attendance::state($s, $now) === 'checkin');

        if (! $slot) {
            return back()->withErrors(['aksi' => 'Tidak ada jadwal yang dapat di-check-in saat ini.']);
        }

        [$geo, $distance] = Attendance::geo($slot, $in['lat'], $in['lng'], $in['accuracy']);

        if ($geo !== 'inside' && blank($in['exception_reason'])) {
            return back()->with('need_exception', $geo)->withErrors(['aksi' => Attendance::geoMessage($geo, $distance, (int) $slot->radius_m)]);
        }

        $tolerance = Setting::int('late_tolerance_minutes');
        $seconds = $slot->start->diffInSeconds($now, false);
        $late = $seconds > $tolerance * 60 ? (int) ceil($seconds / 60) : 0;

        $id = DB::transaction(function () use ($slot, $employee, $now, $in, $geo, $distance, $late) {
            $existing = DB::table('attendances')->where('schedule_id', $slot->schedule_id)->lockForUpdate()->first();

            if ($existing?->check_in_at) {
                return null;
            }

            $row = [
                'employee_id' => $employee->id, 'check_in_at' => $now, 'late_minutes' => $late, 'status' => 'hadir',
                'verification_status' => $geo === 'inside' ? 'menunggu' : 'pengecualian',
                'in_lat' => $in['lat'], 'in_lng' => $in['lng'], 'in_accuracy' => $in['accuracy'] !== null ? (int) round($in['accuracy']) : null,
                'in_distance' => $distance, 'in_geo' => $geo,
                'exception_reason' => $geo === 'inside' ? null : $in['exception_reason'], 'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('attendances')->where('id', $existing->id)->update($row);

                return $existing->id;
            }

            return DB::table('attendances')->insertGetId($row + ['schedule_id' => $slot->schedule_id, 'created_at' => now()]);
        });

        if (! $id) {
            return back()->withErrors(['aksi' => 'Anda sudah check-in untuk jadwal ini.']);
        }

        AuditLog::note('Check-in', 'attendances', $id, null, ['late_minutes' => $late, 'geo' => $geo]);

        $text = 'Check-in tercatat pukul '.$now->format('H:i:s').' WIB'.($late ? ", terlambat {$late} menit" : ', tepat waktu').'.';

        return back()->with('success', $geo === 'inside' ? $text : $text.' Absensi berstatus pengecualian dan menunggu persetujuan Supervisor.');
    }

    public function checkOut(Request $request): RedirectResponse
    {
        $in = $this->input($request);
        $employee = $this->employee($request);
        $now = now();

        $slot = Attendance::slots($employee->id)->first(fn ($s) => Attendance::state($s, $now) === 'checkout');

        if (! $slot) {
            return back()->withErrors(['aksi' => 'Tidak ada absensi yang dapat di-check-out saat ini. Jika batas waktu terlewat, ajukan koreksi absensi.']);
        }

        [$geo, $distance] = Attendance::geo($slot, $in['lat'], $in['lng'], $in['accuracy']);

        if ($geo !== 'inside' && blank($in['exception_reason'])) {
            return back()->with('need_exception', $geo)->withErrors(['aksi' => Attendance::geoMessage($geo, $distance, (int) $slot->radius_m)]);
        }

        $early = $now->lt($slot->end) ? (int) ceil($now->diffInSeconds($slot->end, false) / 60) : 0;

        if ($early > 0 && blank($in['early_leave_reason'])) {
            return back()->with('need_early', $early)->withErrors(['aksi' => "Check-out {$early} menit sebelum jadwal selesai. Isi alasan pulang lebih awal."]);
        }

        $attendance = DB::table('attendances')->find($slot->attendance_id);
        $exception = $geo === 'inside' ? $attendance->exception_reason : trim(($attendance->exception_reason ? $attendance->exception_reason.' | ' : '').'Check-out: '.$in['exception_reason']);

        DB::table('attendances')->where('id', $attendance->id)->update([
            'check_out_at' => $now, 'out_lat' => $in['lat'], 'out_lng' => $in['lng'],
            'out_accuracy' => $in['accuracy'] !== null ? (int) round($in['accuracy']) : null, 'out_distance' => $distance, 'out_geo' => $geo,
            'early_leave_minutes' => $early, 'early_leave_reason' => $early ? $in['early_leave_reason'] : null,
            'exception_reason' => $exception,
            'verification_status' => $geo === 'inside' ? $attendance->verification_status : 'pengecualian',
            'updated_at' => now(),
        ]);

        AuditLog::note('Check-out', 'attendances', $attendance->id, null, ['early_leave_minutes' => $early, 'geo' => $geo]);

        return back()->with('success', 'Check-out tercatat pukul '.$now->format('H:i:s').' WIB'.($early ? ", pulang lebih awal {$early} menit (menunggu verifikasi)." : '.'));
    }

    /** Supervisor memverifikasi semua absensi lengkap dan normal pada satu tanggal. */
    public function verifyAll(Request $request): RedirectResponse
    {
        $data = $request->validate(['tanggal' => ['required', 'date']], ['required' => 'Pilih tanggal terlebih dahulu.', 'date' => 'Tanggal tidak valid.']);
        $ids = Scope::employeeIds($request->user());

        $query = DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->where('s.work_date', $data['tanggal'])->where('a.verification_status', 'menunggu')
            ->where('a.status', 'hadir')->whereNotNull('a.check_out_at')->where('a.early_leave_minutes', 0)
            ->when($ids !== null, fn ($q) => $q->whereIn('a.employee_id', $ids));

        $targets = $query->pluck('a.id');

        DB::table('attendances')->whereIn('id', $targets)->update([
            'verification_status' => 'terverifikasi', 'reviewed_by' => $request->user()->id, 'reviewed_at' => now(), 'updated_at' => now(),
        ]);

        AuditLog::note('Verifikasi absensi massal', 'attendances', 0, null, ['tanggal' => $data['tanggal'], 'jumlah' => $targets->count()]);

        return back()->with('success', $targets->count().' absensi diverifikasi. Absensi pengecualian atau pulang awal harus diperiksa satu per satu.');
    }

    private function input(Request $request): array
    {
        $data = $request->validate([
            'lat' => ['nullable', 'numeric', 'between:-90,90'], 'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'accuracy' => ['nullable', 'numeric', 'min:0'], 'exception_reason' => ['nullable', 'string', 'max:500'],
            'early_leave_reason' => ['nullable', 'string', 'max:500'],
        ], ['numeric' => 'Data lokasi tidak valid.', 'between' => 'Data lokasi tidak valid.', 'max' => 'Alasan terlalu panjang (maks. 500 karakter).']);

        return [
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null, 'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            'accuracy' => isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            'exception_reason' => $data['exception_reason'] ?? null, 'early_leave_reason' => $data['early_leave_reason'] ?? null,
        ];
    }

    private function employee(Request $request): object
    {
        $employee = $request->user()->employee;
        abort_unless($employee, 403, 'Akun Anda belum ditautkan ke data karyawan.');

        return $employee;
    }
}

<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KoreksiModule extends WorkflowModule
{
    public function slug(): string { return 'koreksi-absensi'; }

    public function table(): string { return 'attendance_corrections'; }

    public function multipart(): bool { return true; }

    protected function noun(): string { return 'Koreksi absensi'; }

    public function createLabel(): string { return 'Ajukan Koreksi'; }

    public function ownerEmployeeId(object $rec): ?int
    {
        return DB::table('attendances')->where('id', $rec->attendance_id)->value('employee_id');
    }

    public function canCreate(User $u): bool
    {
        return in_array($u->role, [Role::Karyawan, Role::Leader], true) && $u->employee !== null;
    }

    public function fields(User $u, ?object $rec): array
    {
        $options = DB::table('schedules as s')->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->where('s.employee_id', $u->employee?->id ?? 0)
            ->whereBetween('s.work_date', [today()->subDays(14)->toDateString(), today()->toDateString()])
            ->orderByDesc('s.work_date')->orderBy('s.start_time')
            ->get(['s.id', 's.work_date', 's.shift_name', 's.start_time', 's.end_time', 'l.name'])
            ->mapWithKeys(fn ($s) => [$s->id => Carbon::parse($s->work_date)->format('d/m/Y')." - {$s->shift_name} (".substr($s->start_time, 0, 5).'-'.substr($s->end_time, 0, 5).") - {$s->name}"])->all();

        return [
            ['name' => 'schedule_id', 'label' => 'Jadwal yang dikoreksi', 'type' => 'select', 'options' => $options, 'col' => 12, 'required' => true, 'help' => 'Jadwal 14 hari terakhir.'],
            ['name' => 'requested_check_in', 'label' => 'Jam check-in yang seharusnya', 'type' => 'time', 'col' => 4],
            ['name' => 'requested_check_out', 'label' => 'Jam check-out yang seharusnya', 'type' => 'time', 'col' => 4],
            ['name' => 'attachment', 'label' => 'Bukti pendukung (PDF/JPG/PNG, maks. 2 MB)', 'type' => 'file', 'col' => 4],
            ['name' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'col' => 12, 'required' => true],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'requested_check_in' => ['nullable', 'date_format:H:i'],
            'requested_check_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $emp = $u->employee->id;
        $schedule = DB::table('schedules')->where('id', $data['schedule_id'])->where('employee_id', $emp)->first();

        if (! $schedule) {
            $this->fail('schedule_id', 'Jadwal tersebut bukan milik Anda.');
        }

        if (empty($data['requested_check_in']) && empty($data['requested_check_out'])) {
            $this->fail('requested_check_in', 'Isi jam check-in atau check-out yang seharusnya.');
        }

        $status = $this->initialStatus($u, $emp);

        $id = DB::transaction(function () use ($schedule, $emp, $data, $u, $status, $request) {
            $att = DB::table('attendances')->where('schedule_id', $schedule->id)->lockForUpdate()->first();

            if (! $att) {
                $attId = DB::table('attendances')->insertGetId([
                    'schedule_id' => $schedule->id, 'employee_id' => $emp, 'status' => 'absen', 'verification_status' => 'menunggu',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $att = DB::table('attendances')->find($attId);
            }

            if (DB::table('attendance_corrections')->where('attendance_id', $att->id)->where('status', 'like', 'menunggu_%')->exists()) {
                $this->fail('schedule_id', 'Sudah ada koreksi yang menunggu keputusan untuk jadwal ini.');
            }

            return DB::table('attendance_corrections')->insertGetId([
                'attendance_id' => $att->id, 'requested_by' => $u->id,
                'requested_check_in' => $data['requested_check_in'] ?? null, 'requested_check_out' => $data['requested_check_out'] ?? null,
                'original_check_in' => $att->check_in_at, 'original_check_out' => $att->check_out_at,
                'reason' => $data['reason'], 'status' => $status, 'attachment' => $this->storeFile($request, 'attachment', 'koreksi'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        $this->audit('Ajukan koreksi absensi', $id, null, ['schedule_id' => $schedule->id, 'status' => $status], $data['reason']);
        $this->notifyNew($status, $emp, 'Koreksi absensi baru', $u->name.': '.$data['reason']);

        return 'Pengajuan koreksi dikirim dan menunggu '.($status === 'menunggu_leader' ? 'rekomendasi Leader.' : 'keputusan Supervisor.');
    }

    protected function onApproved(object $rec, User $u): void
    {
        $att = DB::table('attendances')->find($rec->attendance_id);
        $sch = DB::table('schedules')->find($att->schedule_id);
        [, $shiftEnd] = $this->interval($sch->work_date, $sch->start_time, $sch->end_time);
        $start = Carbon::parse("{$sch->work_date} {$sch->start_time}");

        $at = function (?string $time) use ($sch, $start) {
            if (! $time) {
                return null;
            }

            $c = Carbon::parse("{$sch->work_date} {$time}");

            return substr($time, 0, 5) < substr($sch->start_time, 0, 5) && $sch->end_time <= $sch->start_time ? $c->addDay() : $c;
        };

        $in = $at($rec->requested_check_in) ?? ($att->check_in_at ? Carbon::parse($att->check_in_at) : null);
        $out = $at($rec->requested_check_out) ?? ($att->check_out_at ? Carbon::parse($att->check_out_at) : null);

        $seconds = $in ? $start->diffInSeconds($in, false) : 0;
        $late = $in && $seconds > Setting::int('late_tolerance_minutes') * 60 ? (int) ceil($seconds / 60) : 0;
        $early = $out && $out->lt($shiftEnd) ? (int) ceil($out->diffInSeconds($shiftEnd, false) / 60) : 0;

        DB::table('attendances')->where('id', $att->id)->update([
            'check_in_at' => $in, 'check_out_at' => $out, 'late_minutes' => $late, 'early_leave_minutes' => $early,
            'status' => 'hadir', 'verification_status' => 'terverifikasi', 'reviewed_by' => $u->id, 'reviewed_at' => now(),
            'exception_reason' => 'Koreksi #'.$rec->id.' disetujui (manual_exception)', 'updated_at' => now(),
        ]);
    }
}

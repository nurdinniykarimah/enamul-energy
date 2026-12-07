<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class JadwalModule extends BaseModule
{
    public function slug(): string { return 'jadwal'; }

    public function table(): string { return 'schedules'; }

    public function partial(): ?string { return 'modul.jadwal-template'; }

    public function listPartial(): ?string { return 'modul.jadwal-salin'; }

    public function canCreate(User $u): bool { return $u->role === Role::Admin; }

    public function canEdit(User $u, object $rec): bool
    {
        return $u->role === Role::Admin && ! DB::table('attendances')->where('schedule_id', $rec->id)->exists();
    }

    public function createLabel(): string { return 'Tambah Jadwal'; }

    public function fields(User $u, ?object $rec): array
    {
        return [
            ['name' => 'employee_id', 'label' => 'Karyawan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'required' => true],
            ['name' => 'work_location_id', 'label' => 'Lokasi', 'type' => 'select', 'options' => $this->locationOptions(), 'required' => true],
            ['name' => 'work_date', 'label' => 'Tanggal', 'type' => 'date', 'required' => true, 'col' => 4],
            ['name' => 'shift_name', 'label' => 'Nama Shift', 'col' => 4, 'required' => true],
            ['name' => 'break_minutes', 'label' => 'Istirahat (menit)', 'type' => 'number', 'col' => 4, 'value' => $rec->break_minutes ?? 0],
            ['name' => 'start_time', 'label' => 'Jam Mulai', 'type' => 'time', 'col' => 4, 'required' => true],
            ['name' => 'end_time', 'label' => 'Jam Selesai', 'type' => 'time', 'col' => 4, 'required' => true, 'help' => 'Jika lebih kecil dari jam mulai, shift dianggap lewat tengah malam.'],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_location_id' => ['required', 'integer', 'exists:work_locations,id'],
            'work_date' => ['required', 'date'],
            'shift_name' => ['required', 'string', 'max:30'],
            'break_minutes' => ['nullable', 'integer', 'between:0,240'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $data['break_minutes'] = (int) ($data['break_minutes'] ?? 0);

        if ($error = $this->conflict($data, $rec?->id)) {
            $this->fail('employee_id', $error);
        }

        $id = $this->persist($data, $rec);
        $this->audit($rec ? 'Ubah jadwal' : 'Tambah jadwal', $id, $rec ? array_intersect_key((array) $rec, $data) : null, $data);

        return $rec ? 'Jadwal diperbarui.' : 'Jadwal ditambahkan.';
    }

    /** Pesan kesalahan bila jadwal tidak valid, atau null bila boleh disimpan. */
    public function conflict(array $d, ?int $ignoreId): ?string
    {
        if ($d['start_time'] === $d['end_time']) {
            return 'Jam mulai dan jam selesai tidak boleh sama.';
        }

        $employee = DB::table('employees')->find($d['employee_id']);

        if (! $employee?->is_active) {
            return 'Karyawan nonaktif tidak dapat dijadwalkan.';
        }

        [$from, $to] = $this->interval($d['work_date'], $d['start_time'], $d['end_time']);

        if ($from->diffInMinutes($to) - (int) ($d['break_minutes'] ?? 0) > 480) {
            return 'Jam kerja bersih melebihi 8 jam per hari.';
        }

        $hasPlacement = DB::table('assignments')->where('employee_id', $d['employee_id'])->where('work_location_id', $d['work_location_id'])
            ->where('status', 'aktif')->where('start_date', '<=', $d['work_date'])
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $d['work_date']))->exists()
            || DB::table('backup_assignments')->where('employee_id', $d['employee_id'])->where('to_location_id', $d['work_location_id'])
                ->where('work_date', $d['work_date'])->whereIn('status', ['disetujui', 'terverifikasi'])->exists();

        if (! $hasPlacement) {
            return 'Karyawan tidak memiliki penempatan aktif di lokasi tersebut pada tanggal itu.';
        }

        $date = \Carbon\Carbon::parse($d['work_date']);
        $others = DB::table('schedules')->where('employee_id', $d['employee_id'])
            ->whereBetween('work_date', [$date->copy()->subDay()->toDateString(), $date->copy()->addDay()->toDateString()])
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->get();

        foreach ($others as $o) {
            [$f, $t] = $this->interval($o->work_date, $o->start_time, $o->end_time);

            if ($from->lt($t) && $f->lt($to)) {
                return 'Jadwal bentrok dengan shift '.$o->shift_name.' tanggal '.\Carbon\Carbon::parse($o->work_date)->format('d/m/Y').'.';
            }
        }

        return null;
    }

    /** Menyalin jadwal satu minggu (7 hari mulai tanggal sumber) ke minggu berikutnya. */
    public function copyWeek(string $sourceStart): string
    {
        $start = \Carbon\Carbon::parse($sourceStart);
        $source = DB::table('schedules')->whereBetween('work_date', [$start->toDateString(), $start->copy()->addDays(6)->toDateString()])->get();
        $copied = 0;
        $skipped = 0;

        foreach ($source as $s) {
            $row = [
                'employee_id' => $s->employee_id, 'work_location_id' => $s->work_location_id, 'shift_name' => $s->shift_name,
                'start_time' => substr($s->start_time, 0, 5), 'end_time' => substr($s->end_time, 0, 5), 'break_minutes' => $s->break_minutes,
                'work_date' => \Carbon\Carbon::parse($s->work_date)->addDays(7)->toDateString(),
            ];

            if ($this->conflict($row, null)) {
                $skipped++;

                continue;
            }

            $this->persist($row, null);
            $copied++;
        }

        $this->audit('Salin jadwal mingguan', 0, null, ['sumber' => $start->toDateString(), 'disalin' => $copied, 'dilewati' => $skipped]);

        return "{$copied} jadwal disalin ke minggu berikutnya, {$skipped} dilewati karena bentrok atau penempatan tidak valid.";
    }

    public function actions(User $u, object $rec): array
    {
        if (! $this->canEdit($u, $rec)) {
            return [];
        }

        return [$this->link($rec), $this->post('hapus', 'Hapus', 'outline-danger', 'none', 'Jadwal akan dihapus. Jadwal yang sudah memiliki absensi tidak dapat dihapus.')];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        if (DB::table('attendances')->where('schedule_id', $rec->id)->exists()) {
            $this->fail('aksi', 'Jadwal yang sudah memiliki absensi tidak dapat dihapus.');
        }

        DB::table('schedules')->where('id', $rec->id)->delete();
        $this->audit('Hapus jadwal', $rec->id, ['employee_id' => $rec->employee_id, 'work_date' => $rec->work_date, 'shift_name' => $rec->shift_name]);

        return 'Jadwal dihapus.';
    }
}

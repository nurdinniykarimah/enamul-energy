<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LemburModule extends WorkflowModule
{
    public function slug(): string { return 'lembur'; }

    public function table(): string { return 'overtimes'; }

    protected function noun(): string { return 'Lembur'; }

    public function createLabel(): string { return 'Ajukan Lembur'; }

    public function canCreate(User $u): bool
    {
        return in_array($u->role, [Role::Karyawan, Role::Leader, Role::Supervisor, Role::Admin], true);
    }

    public function canEdit(User $u, object $rec): bool
    {
        return false;
    }

    public function fields(User $u, ?object $rec): array
    {
        return [
            ['name' => 'employee_id', 'label' => 'Karyawan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'col' => 6, 'required' => true, 'help' => 'Bila Anda mengajukan untuk orang lain, karyawan tersebut harus menerima dulu.'],
            ['name' => 'work_location_id', 'label' => 'Lokasi', 'type' => 'select', 'options' => $this->locationOptions(), 'col' => 6, 'required' => true],
            ['name' => 'work_date', 'label' => 'Tanggal', 'type' => 'date', 'col' => 4, 'required' => true],
            ['name' => 'start_time', 'label' => 'Jam Mulai', 'type' => 'time', 'col' => 4, 'required' => true],
            ['name' => 'end_time', 'label' => 'Jam Selesai', 'type' => 'time', 'col' => 4, 'required' => true],
            ['name' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'col' => 12, 'required' => true],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_location_id' => ['required', 'integer', 'exists:work_locations,id'],
            'work_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $emp = (int) $data['employee_id'];

        if (! array_key_exists($emp, $this->employeeOptions($u))) {
            $this->fail('employee_id', 'Karyawan di luar tim Anda.');
        }

        if ($data['start_time'] === $data['end_time']) {
            $this->fail('end_time', 'Jam selesai harus berbeda dari jam mulai.');
        }

        [$from, $to] = $this->interval($data['work_date'], $data['start_time'], $data['end_time']);

        $clash = DB::table('overtimes')->where('employee_id', $emp)->whereNotIn('status', ['ditolak', 'dibatalkan'])
            ->whereBetween('work_date', [$from->copy()->subDay()->toDateString(), $to->toDateString()])->get()
            ->contains(function ($o) use ($from, $to) {
                [$a, $b] = $this->interval($o->work_date, $o->start_time, $o->end_time);

                return $a->lt($to) && $b->gt($from);
            });

        if ($clash) {
            $this->fail('start_time', 'Waktu lembur bentrok dengan lembur lain.');
        }

        $self = $this->myEmployeeId($u) === $emp;
        $status = $self ? $this->initialStatus($u, $emp) : 'menunggu_karyawan';

        $id = $this->persist($data + ['status' => $status, 'requested_by' => $u->id, 'accepted_at' => $self ? now() : null], null);
        $this->audit('Ajukan lembur', $id, null, ['status' => $status] + $data, $data['reason']);

        if ($status === 'menunggu_karyawan') {
            Notify::employee($emp, 'Penugasan lembur menunggu persetujuan Anda', $data['work_date'].' '.$data['start_time'].'-'.$data['end_time'], route('lembur'));

            return 'Lembur diajukan dan menunggu persetujuan karyawan yang bersangkutan.';
        }

        $this->notifyNew($status, $emp, 'Pengajuan lembur baru', $data['reason']);

        return 'Pengajuan lembur dikirim.';
    }

    public function actions(User $u, object $rec): array
    {
        $emp = (int) $rec->employee_id;
        $mine = $this->myEmployeeId($u) === $emp;

        if ($rec->status === 'menunggu_karyawan' && $mine) {
            return [$this->post('terima', 'Terima Lembur', 'success'), $this->post('tolak_karyawan', 'Tolak', 'outline-danger', 'required')];
        }

        if ($rec->status === 'disetujui' && ($mine || $this->isLeaderOf($u, $emp))) {
            return [$this->post('aktual', 'Catat Jam Aktual', 'primary', 'none')];
        }

        if ($rec->status === 'menunggu_verifikasi' && $this->isDecider($u, $emp)) {
            return [$this->post('verifikasi', 'Verifikasi', 'success', 'optional'), $this->post('tolak_aktual', 'Kembalikan', 'outline-danger', 'required')];
        }

        return parent::actions($u, $rec);
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $emp = (int) $rec->employee_id;

        switch ($action) {
            case 'terima':
                $status = $this->initialStatus($u, $emp);
                $this->persist(['status' => $status, 'accepted_at' => now()], $rec);
                $this->audit('Karyawan menerima lembur', $rec->id, ['status' => $rec->status], ['status' => $status]);
                $this->notifyNew($status, $emp, 'Lembur diterima karyawan', $rec->reason);

                return 'Lembur diterima dan diteruskan untuk persetujuan.';

            case 'tolak_karyawan':
                $this->persist(['status' => 'dibatalkan', 'decision_note' => $note], $rec);
                $this->audit('Karyawan menolak lembur', $rec->id, ['status' => $rec->status], ['status' => 'dibatalkan'], $note);

                return 'Penugasan lembur ditolak.';

            case 'aktual':
                $start = request('actual_start');
                $end = request('actual_end');

                if (! preg_match('/^\d{2}:\d{2}$/', (string) $start) || ! preg_match('/^\d{2}:\d{2}$/', (string) $end) || $start === $end) {
                    $this->fail('actual_start', 'Jam aktual tidak valid.');
                }

                $this->persist(['actual_start' => $start, 'actual_end' => $end, 'actual_break_minutes' => max(0, (int) request('actual_break_minutes', 0)), 'status' => 'menunggu_verifikasi'], $rec);
                $this->audit('Catat jam aktual lembur', $rec->id, null, ['actual_start' => $start, 'actual_end' => $end]);
                Notify::deciders($emp, 'Lembur menunggu verifikasi', $start.'-'.$end, route('lembur'));

                return 'Jam aktual tersimpan dan menunggu verifikasi Supervisor.';

            case 'verifikasi':
                $this->persist(['status' => 'terverifikasi', 'verified_by' => $u->id, 'verified_at' => now()], $rec);
                $this->audit('Verifikasi lembur', $rec->id, ['status' => $rec->status], ['status' => 'terverifikasi'], $note);
                Notify::employee($emp, 'Lembur terverifikasi', $note, route('lembur'));

                return 'Lembur terverifikasi dan akan masuk perhitungan gaji.';

            case 'tolak_aktual':
                $this->persist(['status' => 'disetujui', 'decision_note' => $note], $rec);
                $this->audit('Kembalikan jam aktual lembur', $rec->id, null, null, $note);
                Notify::employee($emp, 'Jam aktual lembur dikembalikan', $note, route('lembur'));

                return 'Jam aktual dikembalikan untuk diperbaiki.';
        }

        return parent::perform($u, $rec, $action, $note);
    }

    protected function onApproved(object $rec, User $u): void
    {
        // Jam aktual dicatat setelah pelaksanaan, lalu diverifikasi sebelum masuk payroll.
    }
}

<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenggantiModule extends BaseModule
{
    public function slug(): string { return 'pengganti'; }

    public function table(): string { return 'replacements'; }

    public function createLabel(): string { return 'Usulkan Pengganti'; }

    public function canCreate(User $u): bool { return in_array($u->role, [Role::Leader, Role::Admin], true); }

    public function fields(User $u, ?object $rec): array
    {
        $all = DB::table('employees')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'employee_code'])
            ->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->employee_code})"])->all();

        return [
            ['name' => 'employee_id', 'label' => 'Karyawan yang digantikan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'required' => true],
            ['name' => 'replacement_employee_id', 'label' => 'Karyawan pengganti', 'type' => 'select', 'options' => $all, 'required' => true],
            ['name' => 'work_date', 'label' => 'Tanggal', 'type' => 'date', 'col' => 4, 'required' => true],
            ['name' => 'work_location_id', 'label' => 'Lokasi', 'type' => 'select', 'options' => $this->locationOptions(), 'col' => 8, 'required' => true],
            ['name' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'col' => 12, 'required' => true],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'replacement_employee_id' => ['required', 'integer', 'exists:employees,id', 'different:employee_id'],
            'work_date' => ['required', 'date'],
            'work_location_id' => ['required', 'integer', 'exists:work_locations,id'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        if (! array_key_exists((int) $data['employee_id'], $this->employeeOptions($u))) {
            $this->fail('employee_id', 'Karyawan di luar tim Anda.');
        }

        if (! DB::table('employees')->where('id', $data['replacement_employee_id'])->value('is_active')) {
            $this->fail('replacement_employee_id', 'Pengganti harus karyawan aktif.');
        }

        if (DB::table('schedules')->where('employee_id', $data['replacement_employee_id'])->where('work_date', $data['work_date'])->exists()) {
            $this->fail('replacement_employee_id', 'Pengganti sudah memiliki jadwal pada tanggal tersebut (bentrok).');
        }

        if (DB::table('replacements')->where('employee_id', $data['employee_id'])->where('work_date', $data['work_date'])->whereNotIn('verification_status', ['ditolak'])->exists()) {
            $this->fail('employee_id', 'Sudah ada pengganti untuk karyawan dan tanggal tersebut.');
        }

        $leave = DB::table('leave_requests')->where('employee_id', $data['employee_id'])->whereNotIn('status', ['ditolak', 'dibatalkan'])
            ->where('start_date', '<=', $data['work_date'])->where('end_date', '>=', $data['work_date'])->value('id');

        $id = $this->persist($data + ['leave_request_id' => $leave, 'verification_status' => 'menunggu', 'requested_by' => $u->id], null);
        $this->audit('Usulkan pengganti', $id, null, $data, $data['reason']);
        Notify::deciders((int) $data['employee_id'], 'Usulan pengganti menunggu persetujuan', $data['reason'], route('pengganti'));

        return 'Usulan pengganti dikirim ke Supervisor. Pengganti dihitung hadir bila ia check-in dan absensinya terverifikasi.';
    }

    public function actions(User $u, object $rec): array
    {
        if ($rec->verification_status !== 'menunggu' || ! $this->isDecider($u, (int) $rec->employee_id)) {
            return [];
        }

        return [$this->post('setuju', 'Setujui', 'success', 'optional'), $this->post('tolak', 'Tolak', 'outline-danger', 'required')];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $status = $action === 'setuju' ? 'terverifikasi' : 'ditolak';
        $this->persist(['verification_status' => $status, 'decision_note' => $note, 'reviewed_by' => $u->id, 'reviewed_at' => now()], $rec);
        $this->audit("Keputusan pengganti: $status", $rec->id, ['verification_status' => $rec->verification_status], ['verification_status' => $status], $note);
        Notify::employee((int) $rec->replacement_employee_id, 'Penugasan sebagai pengganti '.($status === 'terverifikasi' ? 'disetujui' : 'dibatalkan'), 'Tanggal '.$rec->work_date, route('jadwal-saya'));

        return $status === 'terverifikasi' ? 'Pengganti disetujui.' : 'Pengganti ditolak.';
    }
}

<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenempatanModule extends BaseModule
{
    public function slug(): string { return 'penempatan'; }

    public function table(): string { return 'assignments'; }

    public function canCreate(User $u): bool { return $u->role === Role::Admin; }

    public function canEdit(User $u, object $rec): bool { return $u->role === Role::Admin; }

    public function createLabel(): string { return 'Tambah Penempatan'; }

    public function fields(User $u, ?object $rec): array
    {
        return [
            ['name' => 'employee_id', 'label' => 'Karyawan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'required' => true],
            ['name' => 'work_location_id', 'label' => 'Lokasi', 'type' => 'select', 'options' => $this->locationOptions(), 'required' => true],
            ['name' => 'leader_id', 'label' => 'Leader', 'type' => 'select', 'options' => $this->employeeOptions($u, false, 'Leader'), 'placeholder' => 'Tanpa Leader'],
            ['name' => 'supervisor_id', 'label' => 'Supervisor', 'type' => 'select', 'options' => $this->employeeOptions($u, false, 'Supervisor'), 'placeholder' => 'Tanpa Supervisor'],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'help' => 'Kosongkan jika belum ada tanggal akhir.'],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'work_location_id' => ['required', 'integer', 'exists:work_locations,id'],
            'leader_id' => ['nullable', 'integer', 'exists:employees,id'],
            'supervisor_id' => ['nullable', 'integer', 'exists:employees,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $employee = DB::table('employees')->find($data['employee_id']);

        if (! $employee->is_active) {
            $this->fail('employee_id', 'Karyawan nonaktif tidak dapat ditempatkan.');
        }

        foreach (['leader_id', 'supervisor_id'] as $field) {
            if (($data[$field] ?? null) == $data['employee_id']) {
                $this->fail($field, 'Leader/Supervisor tidak boleh sama dengan karyawan yang ditempatkan.');
            }
        }

        $end = $data['end_date'] ?? null;

        $overlap = DB::table('assignments')->where('employee_id', $data['employee_id'])->where('status', 'aktif')
            ->when($rec, fn ($q) => $q->where('id', '!=', $rec->id))
            ->when($end, fn ($q) => $q->where('start_date', '<=', $end))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhere('end_date', '>=', $data['start_date']))
            ->exists();

        if ($overlap) {
            $this->fail('employee_id', 'Karyawan sudah memiliki penempatan aktif pada periode tersebut. Akhiri penempatan lama terlebih dahulu (mutasi).');
        }

        $data['status'] = ($end && $end < today()->toDateString()) ? 'selesai' : 'aktif';
        $id = $this->persist($data, $rec);
        $this->audit($rec ? 'Ubah penempatan' : 'Tambah penempatan', $id, $rec ? array_intersect_key((array) $rec, $data) : null, $data);

        return $rec ? 'Penempatan diperbarui.' : 'Penempatan ditambahkan.';
    }

    public function actions(User $u, object $rec): array
    {
        if (! $this->canEdit($u, $rec)) {
            return [];
        }

        $items = [$this->link($rec)];

        if ($rec->status === 'aktif') {
            $items[] = $this->post('akhiri', 'Akhiri', 'outline-danger', 'optional', 'Penempatan diakhiri hari ini. Riwayat tetap tersimpan.');
        }

        return $items;
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $end = ($rec->end_date && $rec->end_date < today()->toDateString()) ? $rec->end_date : today()->toDateString();
        $this->persist(['end_date' => $end, 'status' => 'selesai'], $rec);
        $this->audit('Akhiri penempatan', $rec->id, ['status' => $rec->status, 'end_date' => $rec->end_date], ['status' => 'selesai', 'end_date' => $end], $note);

        return 'Penempatan diakhiri. Untuk mutasi, buat penempatan baru di lokasi tujuan.';
    }
}

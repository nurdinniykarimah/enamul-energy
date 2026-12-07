<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TransportModule extends WorkflowModule
{
    public function slug(): string { return 'transport-backup'; }

    public function table(): string { return 'backup_assignments'; }

    protected function noun(): string { return 'Transport back-up'; }

    public function createLabel(): string { return 'Ajukan Back-up'; }

    public function canCreate(User $u): bool
    {
        return in_array($u->role, [Role::Karyawan, Role::Leader, Role::Supervisor, Role::Admin], true);
    }

    public function fields(User $u, ?object $rec): array
    {
        $locations = $this->locationOptions();

        return [
            ['name' => 'employee_id', 'label' => 'Karyawan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'col' => 12, 'required' => true],
            ['name' => 'from_location_id', 'label' => 'Lokasi Asal', 'type' => 'select', 'options' => $locations, 'col' => 4, 'required' => true],
            ['name' => 'to_location_id', 'label' => 'Lokasi Tujuan (back-up)', 'type' => 'select', 'options' => $locations, 'col' => 4, 'required' => true, 'help' => 'Tarif transport mengikuti lokasi tujuan yang ditetapkan Keuangan.'],
            ['name' => 'work_date', 'label' => 'Tanggal', 'type' => 'date', 'col' => 4, 'required' => true],
            ['name' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'col' => 12, 'required' => true],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'from_location_id' => ['required', 'integer', 'exists:work_locations,id'],
            'to_location_id' => ['required', 'integer', 'exists:work_locations,id', 'different:from_location_id'],
            'work_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $emp = (int) $data['employee_id'];

        if (! array_key_exists($emp, $this->employeeOptions($u))) {
            $this->fail('employee_id', 'Karyawan di luar tim Anda.');
        }

        if (DB::table('backup_assignments')->where('employee_id', $emp)->where('work_date', $data['work_date'])->whereNotIn('status', ['ditolak', 'dibatalkan'])->exists()) {
            $this->fail('work_date', 'Sudah ada pengajuan back-up untuk karyawan dan tanggal tersebut.');
        }

        $status = $this->initialStatus($u, $emp);
        $id = $this->persist($data + ['status' => $status, 'requested_by' => $u->id], null);
        $this->audit('Ajukan transport back-up', $id, null, ['status' => $status] + $data, $data['reason']);
        $this->notifyNew($status, $emp, 'Pengajuan transport back-up', $data['reason']);

        $hasRate = DB::table('transport_rates')->where('work_location_id', $data['to_location_id'])->exists();

        return 'Pengajuan dikirim.'.($hasRate ? '' : ' Catatan: tarif lokasi tujuan belum diatur Keuangan, sehingga belum dihitung di penggajian.');
    }

    public function actions(User $u, object $rec): array
    {
        $items = parent::actions($u, $rec);

        if ($rec->status === 'disetujui' && $this->isDecider($u, (int) $rec->employee_id)) {
            $items[] = $this->post('verifikasi', 'Konfirmasi Hadir di Lokasi', 'success', 'optional', 'Konfirmasi karyawan benar-benar bekerja di lokasi tujuan.');
        }

        return $items;
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        if ($action === 'verifikasi') {
            $this->persist(['status' => 'terverifikasi', 'verified_by' => $u->id], $rec);
            $this->audit('Konfirmasi transport back-up', $rec->id, ['status' => $rec->status], ['status' => 'terverifikasi'], $note);

            return 'Kehadiran di lokasi tujuan dikonfirmasi; transport masuk perhitungan gaji.';
        }

        return parent::perform($u, $rec, $action, $note);
    }

    protected function onApproved(object $rec, User $u): void
    {
        // Transport baru dihitung setelah kehadiran di lokasi tujuan dikonfirmasi.
    }
}

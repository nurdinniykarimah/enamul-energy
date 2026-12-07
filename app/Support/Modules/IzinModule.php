<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Labels;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class IzinModule extends WorkflowModule
{
    public function slug(): string { return 'izin'; }

    public function table(): string { return 'leave_requests'; }

    public function multipart(): bool { return true; }

    protected function noun(): string { return 'Pengajuan izin'; }

    public function createLabel(): string { return 'Ajukan Izin/Cuti'; }

    public function canCreate(User $u): bool
    {
        return in_array($u->role, [Role::Karyawan, Role::Leader], true) && $u->employee !== null;
    }

    public function fields(User $u, ?object $rec): array
    {
        $fields = [];

        if ($u->role === Role::Leader) {
            $fields[] = ['name' => 'employee_id', 'label' => 'Karyawan', 'type' => 'select', 'options' => $this->employeeOptions($u), 'col' => 12, 'required' => true, 'help' => 'Leader dapat membantu input untuk anggota tim; identitas pembantu tercatat.'];
        }

        return array_merge($fields, [
            ['name' => 'category', 'label' => 'Kategori', 'type' => 'select', 'options' => Labels::CATEGORIES, 'col' => 6, 'required' => true],
            ['name' => 'attachment', 'label' => 'Lampiran (PDF/JPG/PNG, maks. 2 MB)', 'type' => 'file', 'col' => 6, 'help' => 'Sakit: surat dokter. Dapat dilengkapi kemudian bila belum ada.'],
            ['name' => 'start_date', 'label' => 'Tanggal Mulai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'end_date', 'label' => 'Tanggal Selesai', 'type' => 'date', 'col' => 6, 'required' => true],
            ['name' => 'reason', 'label' => 'Alasan', 'type' => 'textarea', 'col' => 12, 'required' => true],
        ]);
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'employee_id' => [$u->role === Role::Leader ? 'required' : 'nullable', 'integer', 'exists:employees,id'],
            'category' => ['required', 'in:'.implode(',', array_keys(Labels::CATEGORIES))],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'max:500'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $emp = $u->role === Role::Leader ? (int) $data['employee_id'] : $u->employee->id;

        if ($u->role === Role::Leader && ! array_key_exists($emp, $this->employeeOptions($u))) {
            $this->fail('employee_id', 'Karyawan di luar tim Anda.');
        }

        $start = Carbon::parse($data['start_date']);
        $days = $start->diffInDays(Carbon::parse($data['end_date'])) + 1;
        $cat = $data['category'];

        if (isset(Labels::MAX_DAYS[$cat]) && $days > Labels::MAX_DAYS[$cat]) {
            $this->fail('end_date', 'Kategori ini maksimal '.Labels::MAX_DAYS[$cat].' hari.');
        }

        if (in_array($cat, ['izin_pribadi', 'cuti_tahunan'], true) && $data['start_date'] < today()->toDateString()) {
            $this->fail('start_date', 'Izin pribadi dan cuti tahunan harus diajukan sebelum tanggal pelaksanaan.');
        }

        if (DB::table('leave_requests')->where('employee_id', $emp)->whereNotIn('status', ['ditolak', 'dibatalkan'])
            ->where('start_date', '<=', $data['end_date'])->where('end_date', '>=', $data['start_date'])->exists()) {
            $this->fail('start_date', 'Sudah ada pengajuan izin pada rentang tanggal tersebut.');
        }

        if ($cat === 'cuti_tahunan') {
            $join = DB::table('employees')->where('id', $emp)->value('join_date');

            if (Carbon::parse($join)->gt(today()->subMonths(12))) {
                $this->fail('category', 'Cuti tahunan baru berlaku setelah 12 bulan masa kerja.');
            }

            $used = DB::table('leave_requests')->where('employee_id', $emp)->where('category', 'cuti_tahunan')
                ->whereNotIn('status', ['ditolak', 'dibatalkan'])->whereYear('start_date', $start->year)->get(['start_date', 'end_date'])
                ->sum(fn ($l) => Carbon::parse($l->start_date)->diffInDays(Carbon::parse($l->end_date)) + 1);

            if ($used + $days > 12) {
                $this->fail('category', 'Saldo cuti tahunan tidak cukup (terpakai '.$used.' dari 12 hari tahun ini).');
            }
        }

        $status = $this->initialStatus($u, $emp);

        $id = $this->persist([
            'employee_id' => $emp, 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'category' => $cat,
            'reason' => $data['reason'], 'status' => $status, 'requested_by' => $u->id,
            'attachment' => $this->storeFile($request, 'attachment', 'izin'),
        ], null);

        $this->audit('Ajukan izin', $id, null, ['category' => $cat, 'status' => $status], $data['reason']);
        $this->notifyNew($status, $emp, 'Pengajuan izin baru', Labels::category($cat).': '.$data['reason']);

        return 'Pengajuan dikirim dan menunggu '.($status === 'menunggu_leader' ? 'rekomendasi Leader.' : 'keputusan Supervisor.');
    }

    protected function onApproved(object $rec, User $u): void
    {
        // Dampak payroll dihitung saat periode dihitung, berdasarkan kategori dan data pengganti.
    }
}

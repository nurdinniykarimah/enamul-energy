<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\Labels;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Profil gaji karyawan dan tarif transport per lokasi (diisi Keuangan). */
class GajiMasterController extends Controller
{
    public function profil(Request $request): View
    {
        $q = trim((string) $request->query('q'));
        $rows = DB::table('employees as e')
            ->leftJoin('salary_profiles as p', fn ($j) => $j->on('p.employee_id', '=', 'e.id')->whereNull('p.effective_to'))
            ->where('e.is_active', true)->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('e.name', 'like', "%$q%")->orWhere('e.employee_code', 'like', "%$q%")))
            ->orderBy('e.name')->paginate(20, ['e.id as eid', 'e.name', 'e.employee_code', 'p.*'])->withQueryString();

        return view('payroll.profil', ['page' => config('menu.profil-gaji'), 'rows' => $rows, 'q' => $q, 'canEdit' => $request->user()->accessTo('profil-gaji') === 'kelola']);
    }

    public function simpanProfil(Request $request, int $employee): RedirectResponse
    {
        abort_unless(DB::table('employees')->where('id', $employee)->exists(), 404);
        $data = $request->validate([
            'base_salary' => ['required', 'numeric', 'min:1', 'max:999999999'],
            'fixed_allowance' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'variable_allowance' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'work_pattern' => ['required', 'in:5,6'],
            'effective_from' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:200'],
        ], ['required' => ':attribute wajib diisi.', 'numeric' => ':attribute harus berupa angka.', 'min' => ':attribute tidak valid.', 'in' => ':attribute tidak valid.'],
            ['base_salary' => 'Gaji pokok', 'fixed_allowance' => 'Tunjangan tetap', 'variable_allowance' => 'Tunjangan variabel', 'work_pattern' => 'Pola kerja', 'effective_from' => 'Berlaku mulai']);

        $fixed = (float) ($data['fixed_allowance'] ?? 0);
        $variable = (float) ($data['variable_allowance'] ?? 0);

        if ($data['base_salary'] < 0.75 * ($data['base_salary'] + $fixed + $variable)) {
            return back()->withErrors(['base_salary' => 'Gaji pokok minimal 75% dari total gaji pokok dan tunjangan.'])->withInput();
        }

        if (DB::table('salary_profiles')->where('employee_id', $employee)->where('effective_from', '>=', $data['effective_from'])->exists()) {
            return back()->withErrors(['effective_from' => 'Sudah ada profil dengan tanggal berlaku yang sama atau lebih baru.'])->withInput();
        }

        DB::transaction(function () use ($employee, $data, $fixed, $variable, $request) {
            DB::table('salary_profiles')->where('employee_id', $employee)->whereNull('effective_to')
                ->update(['effective_to' => \Carbon\Carbon::parse($data['effective_from'])->subDay()->toDateString(), 'updated_at' => now()]);

            $id = DB::table('salary_profiles')->insertGetId([
                'employee_id' => $employee, 'base_salary' => $data['base_salary'], 'fixed_allowance' => $fixed, 'variable_allowance' => $variable,
                'work_pattern' => $data['work_pattern'], 'effective_from' => $data['effective_from'], 'note' => $data['note'] ?? null,
                'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            AuditLog::note('Ubah profil gaji', 'salary_profiles', $id, null, ['employee_id' => $employee, 'effective_from' => $data['effective_from']], $data['note'] ?? null);
        });

        return back()->with('success', 'Profil gaji disimpan. Berlaku untuk periode mulai '.\Carbon\Carbon::parse($data['effective_from'])->format('d/m/Y').'.');
    }

    public function aturan(Request $request): View
    {
        $locations = DB::table('work_locations as l')->join('clients as c', 'c.id', '=', 'l.client_id')
            ->leftJoin('transport_rates as r', 'r.work_location_id', '=', 'l.id')->where('l.is_active', true)
            ->orderBy('l.name')->get(['l.id', 'l.code', 'l.name', 'c.name as client', 'r.amount', 'r.effective_from']);

        return view('payroll.aturan', ['page' => config('menu.aturan-gaji'), 'locations' => $locations, 'rules' => $this->rules(), 'canEdit' => $request->user()->accessTo('aturan-gaji') === 'kelola']);
    }

    public function simpanTarif(Request $request, int $location): RedirectResponse
    {
        abort_unless(DB::table('work_locations')->where('id', $location)->exists(), 404);
        $data = $request->validate(['amount' => ['required', 'numeric', 'min:0', 'max:999999999'], 'effective_from' => ['required', 'date']],
            ['required' => ':attribute wajib diisi.', 'numeric' => ':attribute harus berupa angka.'], ['amount' => 'Tarif', 'effective_from' => 'Berlaku mulai']);

        $before = DB::table('transport_rates')->where('work_location_id', $location)->value('amount');
        DB::table('transport_rates')->upsert([['work_location_id' => $location, 'amount' => $data['amount'], 'effective_from' => $data['effective_from'], 'updated_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]],
            ['work_location_id'], ['amount', 'effective_from', 'updated_by', 'updated_at']);
        AuditLog::note('Ubah tarif transport', 'transport_rates', $location, ['amount' => $before], ['amount' => $data['amount']]);

        return back()->with('success', 'Tarif transport disimpan.');
    }

    private function rules(): array
    {
        return [
            ['Gaji Pokok & Tunjangan', 'Pendapatan', 'Profil gaji per karyawan (pokok minimal 75% dari total)', 'Diisi Keuangan'],
            ['Transport Back-up', 'Pendapatan', 'Per penugasan yang disetujui dan kehadirannya dikonfirmasi', 'Tarif per lokasi tujuan (di bawah)'],
            ['Lembur', 'Pendapatan', 'Upah sejam = (pokok + tunjangan tetap) / 173; hanya lembur yang terverifikasi', 'Jam ke-1: 1,5x; berikutnya: 2x'],
            ['Absen tanpa keterangan', 'Potongan', 'Upah harian = upah tetap / 21 (pola 5 hari) atau / 25 (pola 6 hari)', '1,00 x upah harian'],
            ['Izin dengan pengganti', 'Potongan', 'Upah harian; pengganti harus terverifikasi', '0,50 x upah harian'],
            ['Terlambat / pulang awal', 'Potongan', 'Upah tetap / menit kerja terjadwal sebulan', 'x total menit (absensi terverifikasi)'],
        ];
    }

    public static function rupiah($v): string
    {
        return Labels::rupiah($v);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    private const KEYS = ['company_name', 'checkin_open_minutes', 'checkout_close_minutes', 'late_tolerance_minutes', 'default_radius_m', 'max_gps_accuracy_m', 'contract_reminder_days', 'photo_enabled', 'photo_interval_minutes'];

    public function index(): View
    {
        return view('pages.pengaturan', [
            'page' => config('menu.pengaturan'),
            'values' => collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all(),
            'shifts' => DB::table('shift_templates')->orderBy('start_time')->get(),
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'checkin_open_minutes' => ['required', 'integer', 'between:0,720'],
            'checkout_close_minutes' => ['required', 'integer', 'between:0,720'],
            'late_tolerance_minutes' => ['required', 'integer', 'between:0,120'],
            'default_radius_m' => ['required', 'integer', 'between:20,2000'],
            'max_gps_accuracy_m' => ['required', 'integer', 'between:10,1000'],
            'contract_reminder_days' => ['required', 'regex:/^\d{1,3}(,\d{1,3})*$/'],
            'photo_enabled' => ['required', 'in:0,1'],
            'photo_interval_minutes' => ['required', 'integer', 'between:15,240'],
        ], ['required' => ':attribute wajib diisi.', 'integer' => ':attribute harus berupa angka bulat.', 'between' => ':attribute di luar rentang yang diizinkan.', 'in' => ':attribute tidak valid.', 'regex' => 'Format pengingat kontrak: angka dipisah koma, contoh 30,7.'],
            ['company_name' => 'Nama perusahaan', 'checkin_open_minutes' => 'Check-in dibuka', 'checkout_close_minutes' => 'Check-out ditutup', 'late_tolerance_minutes' => 'Toleransi terlambat', 'default_radius_m' => 'Radius bawaan', 'max_gps_accuracy_m' => 'Akurasi GPS maksimum', 'contract_reminder_days' => 'Pengingat kontrak', 'photo_enabled' => 'Foto bukti pengerjaan', 'photo_interval_minutes' => 'Interval foto']);

        $before = collect(self::KEYS)->mapWithKeys(fn ($k) => [$k => Setting::get($k)])->all();

        foreach ($d as $k => $v) {
            Setting::set($k, $v, $request->user()->id);
        }

        AuditLog::note('Ubah pengaturan sistem', 'settings', 0, $before, $d);

        return back()->with('success', 'Pengaturan disimpan.');
    }

    public function simpanShift(Request $request, ?int $id = null): RedirectResponse
    {
        $d = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('shift_templates', 'name')->ignore($id)],
            'start_time' => ['required', 'date_format:H:i'], 'end_time' => ['required', 'date_format:H:i', 'different:start_time'],
            'break_minutes' => ['required', 'integer', 'between:0,240'],
        ], ['required' => ':attribute wajib diisi.', 'unique' => 'Nama shift sudah dipakai.', 'date_format' => ':attribute tidak valid.', 'different' => 'Jam selesai harus berbeda dari jam mulai.', 'between' => ':attribute di luar rentang.'],
            ['name' => 'Nama shift', 'start_time' => 'Jam mulai', 'end_time' => 'Jam selesai', 'break_minutes' => 'Istirahat']);

        if ($id) {
            abort_unless(DB::table('shift_templates')->where('id', $id)->exists(), 404);
            DB::table('shift_templates')->where('id', $id)->update($d + ['updated_at' => now()]);
        } else {
            $id = DB::table('shift_templates')->insertGetId($d + ['created_at' => now(), 'updated_at' => now()]);
        }

        AuditLog::note('Simpan template shift', 'shift_templates', $id, null, $d);

        return back()->with('success', 'Template shift disimpan.');
    }

    public function hapusShift(int $id): RedirectResponse
    {
        DB::table('shift_templates')->where('id', $id)->delete();
        AuditLog::note('Hapus template shift', 'shift_templates', $id);

        return back()->with('success', 'Template shift dihapus. Jadwal yang sudah dibuat tidak terpengaruh.');
    }
}

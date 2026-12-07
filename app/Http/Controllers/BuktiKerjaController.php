<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Support\BuktiKerja;
use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BuktiKerjaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $self = $user->employee?->id;
        $ids = Scope::employeeIds($user);
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->query('tanggal')) ? $request->query('tanggal') : today()->toDateString();
        $q = trim((string) $request->query('q'));

        $active = $self && $user->accessTo('bukti-kerja') === 'ajukan' ? BuktiKerja::active($self) : null;
        $plan = [];
        $current = null;

        if ($active) {
            $plan = BuktiKerja::plan($active, BuktiKerja::counts($active->id));
            $current = BuktiKerja::currentIndex($active);
        }

        // Ringkasan kepatuhan per absensi pada tanggal terpilih.
        $attendances = DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')->join('employees as e', 'e.id', '=', 'a.employee_id')
            ->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->when($ids !== null, fn ($w) => $w->whereIn('a.employee_id', $ids))
            ->where('s.work_date', $date)->whereNotNull('a.check_in_at')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('e.name', 'like', "%$q%")->orWhere('l.name', 'like', "%$q%")))
            ->orderBy('e.name')->limit(100)
            ->get(['a.id', 'a.check_in_at', 'a.check_out_at', 's.work_date', 's.start_time', 's.end_time', 'e.name', 'l.name as location']);

        $counts = DB::table('work_photos')->whereIn('attendance_id', $attendances->pluck('id'))->selectRaw('attendance_id, count(distinct slot_index) n')->groupBy('attendance_id')->pluck('n', 'attendance_id');
        $summary = $attendances->map(fn ($a) => (object) [
            'name' => $a->name, 'location' => $a->location, 'check_in' => substr($a->check_in_at, 11, 5), 'done' => (int) ($counts[$a->id] ?? 0), 'required' => BuktiKerja::required($a), 'attendance_id' => $a->id,
        ]);

        $photos = DB::table('work_photos as p')->join('employees as e', 'e.id', '=', 'p.employee_id')->join('attendances as a', 'a.id', '=', 'p.attendance_id')
            ->join('schedules as s', 's.id', '=', 'a.schedule_id')->join('work_locations as l', 'l.id', '=', 's.work_location_id')
            ->when($ids !== null, fn ($w) => $w->whereIn('p.employee_id', $ids))
            ->whereDate('p.taken_at', $date)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('e.name', 'like', "%$q%")->orWhere('l.name', 'like', "%$q%")))
            ->orderByDesc('p.taken_at')->paginate(12, ['p.id', 'p.slot_index', 'p.note', 'p.taken_at', 'e.name', 'l.name as location'])->withQueryString();

        return view('bukti.index', [
            'page' => config('menu.bukti-kerja'), 'slug' => 'bukti-kerja', 'enabled' => BuktiKerja::enabled(), 'interval' => BuktiKerja::interval(),
            'active' => $active, 'plan' => $plan, 'current' => $current, 'summary' => $summary, 'photos' => $photos, 'date' => $date, 'q' => $q,
            'max' => BuktiKerja::MAX_PER_SLOT,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(BuktiKerja::enabled(), 403, 'Fitur foto bukti pengerjaan sedang dinonaktifkan.');
        $self = $request->user()->employee?->id;
        abort_unless($self, 403, 'Akun Anda belum tertaut ke data karyawan.');

        $data = $request->validate([
            'foto' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'note' => ['nullable', 'string', 'max:200'],
        ], [
            'foto.required' => 'Pilih atau ambil foto terlebih dahulu.', 'foto.image' => 'Berkas harus berupa foto.', 'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 5 MB.', 'foto.uploaded' => 'Foto gagal diunggah. Coba foto dengan ukuran lebih kecil.',
        ]);

        $active = BuktiKerja::active($self);

        if (! $active) {
            return back()->withErrors(['foto' => 'Foto hanya dapat diunggah saat Anda sudah check-in dan belum check-out.']);
        }

        $slot = BuktiKerja::currentIndex($active);

        if ($slot === null) {
            return back()->withErrors(['foto' => 'Waktu check-in belum dimulai.']);
        }

        $id = DB::transaction(function () use ($active, $slot, $self, $data, $request) {
            $n = DB::table('work_photos')->where('attendance_id', $active->id)->where('slot_index', $slot)->lockForUpdate()->count();

            if ($n >= BuktiKerja::MAX_PER_SLOT) {
                return null;
            }

            return DB::table('work_photos')->insertGetId([
                'attendance_id' => $active->id, 'employee_id' => $self, 'slot_index' => $slot, 'interval_minutes' => BuktiKerja::interval(),
                'path' => $request->file('foto')->store('bukti-kerja/'.now()->format('Y/m'), 'local'), 'note' => $data['note'] ?? null,
                'taken_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        if (! $id) {
            return back()->withErrors(['foto' => 'Batas '.BuktiKerja::MAX_PER_SLOT.' foto untuk jam ini sudah tercapai.']);
        }

        AuditLog::note('Unggah foto bukti pengerjaan', 'work_photos', $id, null, ['attendance_id' => $active->id, 'slot' => $slot + 1]);

        return back()->with('success', 'Foto bukti jam ke-'.($slot + 1).' tersimpan ('.now()->format('H:i').').');
    }

    public function foto(Request $request, int $id)
    {
        $photo = DB::table('work_photos')->find($id);
        abort_unless($photo, 404);

        $ids = Scope::employeeIds($request->user());
        abort_unless($ids === null || in_array((int) $photo->employee_id, $ids, true), 403, 'Foto di luar tanggung jawab Anda.');
        abort_unless(Storage::disk('local')->exists($photo->path), 404, 'Berkas foto tidak ditemukan.');

        return Storage::disk('local')->response($photo->path, null, ['Cache-Control' => 'private, max-age=3600']);
    }
}

<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Support\Labels;
use App\Support\Notify;
use App\Support\Payroll;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    public function index(): View
    {
        // Agregasikan item secara terpisah agar kompatibel dengan MariaDB/MySQL
        // yang mengaktifkan ONLY_FULL_GROUP_BY.
        $totals = DB::table('payroll_items')
            ->select('payroll_period_id')
            ->selectRaw('COUNT(*) AS employees')
            ->selectRaw('COALESCE(SUM(net), 0) AS total_net')
            ->groupBy('payroll_period_id');

        $periods = DB::table('payroll_periods as p')
            ->leftJoinSub($totals, 'totals', fn ($join) => $join->on('totals.payroll_period_id', '=', 'p.id'))
            ->orderByDesc('p.year')
            ->orderByDesc('p.month')
            ->get([
                'p.*',
                DB::raw('COALESCE(totals.employees, 0) AS employees'),
                DB::raw('COALESCE(totals.total_net, 0) AS total_net'),
            ]);

        return view('payroll.index', ['page' => config('menu.penggajian'), 'periods' => $periods]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'year' => ['required', 'integer', 'between:2020,2100'],
            'month' => ['required', 'integer', 'between:1,12'],
        ], ['required' => ':attribute wajib diisi.'], ['year' => 'Tahun', 'month' => 'Bulan']);

        if (DB::table('payroll_periods')->where($data)->exists()) {
            return back()->withErrors(['month' => 'Periode tersebut sudah ada.'])->withInput();
        }

        $id = DB::table('payroll_periods')->insertGetId($data + ['status' => 'draft', 'created_by' => $request->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        AuditLog::note('Buat periode gaji', 'payroll_periods', $id, null, $data);

        return redirect()->route('penggajian.show', $id)->with('success', 'Periode dibuat. Klik "Hitung Gaji" untuk menyusun draft.');
    }

    public function show(int $id): View
    {
        $period = $this->period($id);
        $items = DB::table('payroll_items as i')->join('employees as e', 'e.id', '=', 'i.employee_id')
            ->where('i.payroll_period_id', $id)->orderBy('e.name')->get(['i.*', 'e.name', 'e.employee_code']);

        return view('payroll.show', [
            'page' => config('menu.penggajian'), 'period' => $period, 'items' => $items,
            'blockers' => in_array($period->status, ['calculated', 'reopened'], true) ? Payroll::blockers($period) : [],
        ]);
    }

    public function hitung(Request $request, int $id): RedirectResponse
    {
        $period = $this->period($id);
        abort_unless(in_array($period->status, ['draft', 'calculated', 'reopened'], true), 422, 'Periode ini tidak dapat dihitung ulang pada status saat ini.');

        $count = Payroll::calculate($period);
        AuditLog::note('Hitung gaji', 'payroll_periods', $id, null, ['karyawan' => $count]);

        return back()->with('success', "Gaji dihitung untuk $count karyawan. Periksa peringatan sebelum diajukan.");
    }

    public function ajukan(Request $request, int $id): RedirectResponse
    {
        $period = $this->period($id);
        abort_unless(in_array($period->status, ['calculated', 'reopened'], true), 422);

        if ($blockers = Payroll::blockers($period)) {
            return back()->withErrors(['ajukan' => 'Belum dapat diajukan: '.implode(' ', $blockers)]);
        }

        $this->move($period, 'review', ['submitted_at' => now()], 'Ajukan gaji ke Direktur');
        Notify::roles(['direktur'], 'Penggajian menunggu persetujuan', Payroll::monthName($period->month).' '.$period->year, route('penggajian.show', $id));

        return back()->with('success', 'Penggajian diajukan ke Direktur.');
    }

    public function setujui(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->role === Role::Direktur, 403, 'Hanya Direktur yang dapat menyetujui penggajian.');
        $period = $this->period($id);
        abort_unless($period->status === 'review', 422);

        $this->move($period, 'approved', ['approved_by' => $request->user()->id, 'approved_at' => now()], 'Setujui gaji');
        Notify::roles(['keuangan'], 'Penggajian disetujui Direktur', Payroll::monthName($period->month).' '.$period->year, route('penggajian.show', $id));

        return back()->with('success', 'Penggajian disetujui.');
    }

    public function tolak(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->role === Role::Direktur, 403);
        $period = $this->period($id);
        abort_unless($period->status === 'review', 422);
        $note = $request->validate(['note' => ['required', 'string', 'min:3', 'max:500']], ['required' => 'Alasan wajib diisi.'])['note'];

        $this->move($period, 'calculated', ['reopen_reason' => $note], 'Kembalikan gaji ke Keuangan', $note);
        Notify::roles(['keuangan'], 'Penggajian dikembalikan Direktur', $note, route('penggajian.show', $id));

        return back()->with('success', 'Penggajian dikembalikan ke Keuangan.');
    }

    public function bayar(Request $request, int $id): RedirectResponse
    {
        $period = $this->period($id);
        abort_unless($period->status === 'approved', 422, 'Hanya periode yang sudah disetujui yang dapat ditandai dibayar.');
        $data = $request->validate([
            'paid_at' => ['required', 'date'], 'payment_ref' => ['nullable', 'string', 'max:60'],
        ], ['required' => ':attribute wajib diisi.'], ['paid_at' => 'Tanggal bayar', 'payment_ref' => 'Referensi']);

        $this->move($period, 'paid', ['paid_at' => $data['paid_at'], 'payment_ref' => $data['payment_ref'] ?? null, 'locked_at' => now()], 'Tandai gaji dibayar');

        foreach (DB::table('payroll_items')->where('payroll_period_id', $id)->pluck('employee_id') as $emp) {
            Notify::employee($emp, 'Slip gaji tersedia', Payroll::monthName($period->month).' '.$period->year, route('slip-saya'));
        }

        return back()->with('success', 'Periode ditandai dibayar dan dikunci.');
    }

    public function bukaUlang(Request $request, int $id): RedirectResponse
    {
        abort_unless($request->user()->role === Role::Direktur, 403, 'Hanya Direktur yang dapat membuka ulang periode.');
        $period = $this->period($id);
        abort_unless(in_array($period->status, ['approved', 'paid'], true), 422);
        $note = $request->validate(['note' => ['required', 'string', 'min:5', 'max:500']], ['required' => 'Alasan wajib diisi.', 'min' => 'Alasan minimal 5 karakter.'])['note'];

        $this->move($period, 'reopened', ['reopen_reason' => $note, 'locked_at' => null, 'paid_at' => null, 'approved_at' => null], 'Buka ulang periode gaji', $note);
        Notify::roles(['keuangan'], 'Periode gaji dibuka ulang', $note, route('penggajian.show', $id));

        return back()->with('success', 'Periode dibuka ulang. Keuangan perlu menghitung dan mengajukan kembali.');
    }

    public function potongan(Request $request, int $id, int $item): RedirectResponse
    {
        $period = $this->period($id);
        abort_unless(in_array($period->status, ['calculated', 'reopened'], true), 422, 'Potongan manual hanya dapat diubah sebelum diajukan.');
        $data = $request->validate([
            'manual_deduction' => ['required', 'numeric', 'min:0', 'max:999999999'], 'manual_note' => ['nullable', 'string', 'max:200'],
        ], ['required' => ':attribute wajib diisi.', 'numeric' => ':attribute harus berupa angka.', 'min' => ':attribute tidak boleh negatif.']);
        $row = DB::table('payroll_items')->where('id', $item)->where('payroll_period_id', $id)->first();
        abort_unless($row, 404);

        if ((float) $data['manual_deduction'] > 0 && blank($data['manual_note'] ?? null)) {
            return back()->withErrors(['manual_note' => 'Catatan wajib diisi untuk potongan manual.']);
        }

        $total = $row->absence_deduction + $row->permission_deduction + $row->late_deduction + $row->early_deduction + $data['manual_deduction'];
        DB::table('payroll_items')->where('id', $item)->update([
            'manual_deduction' => $data['manual_deduction'], 'manual_note' => $data['manual_note'] ?? null,
            'total_deduction' => $total, 'net' => $row->gross - $total, 'updated_at' => now(),
        ]);
        AuditLog::note('Potongan manual gaji', 'payroll_items', $item, ['manual_deduction' => $row->manual_deduction], ['manual_deduction' => $data['manual_deduction']], $data['manual_note'] ?? null);

        return back()->with('success', 'Potongan manual disimpan.');
    }

    public function csv(int $id): StreamedResponse
    {
        $period = $this->period($id);
        $items = DB::table('payroll_items as i')->join('employees as e', 'e.id', '=', 'i.employee_id')->where('i.payroll_period_id', $id)->orderBy('e.name')->get(['i.*', 'e.name', 'e.employee_code']);
        $name = 'gaji-'.$period->year.'-'.str_pad($period->month, 2, '0', STR_PAD_LEFT).'.csv';

        return response()->streamDownload(function () use ($items) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Nama', 'Gaji Pokok+Tunjangan Tetap', 'Tunjangan Variabel', 'Lembur', 'Transport', 'Pot. Absen', 'Pot. Izin', 'Pot. Terlambat', 'Pot. Pulang Awal', 'Pot. Manual', 'Pendapatan Kotor', 'Total Potongan', 'Gaji Bersih'], ';');

            foreach ($items as $i) {
                fputcsv($out, [$i->employee_code, $i->name, $i->base_amount, $i->variable_allowance, $i->overtime_amount, $i->transport_amount, $i->absence_deduction, $i->permission_deduction, $i->late_deduction, $i->early_deduction, $i->manual_deduction, $i->gross, $i->total_deduction, $i->net], ';');
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function slip(Request $request, int $id, int $item): View
    {
        $period = $this->period($id);
        $row = DB::table('payroll_items as i')->join('employees as e', 'e.id', '=', 'i.employee_id')
            ->where('i.id', $item)->where('i.payroll_period_id', $id)->first(['i.*', 'e.name', 'e.employee_code', 'e.position']);
        abort_unless($row, 404);

        $mine = $request->user()->employee?->id === $row->employee_id;
        $finance = in_array($request->user()->role, [Role::Keuangan, Role::Direktur], true);
        abort_unless($finance || ($mine && in_array($period->status, ['approved', 'paid'], true)), 403, 'Slip ini belum tersedia atau bukan milik Anda.');

        return view('payroll.slip', ['period' => $period, 'i' => $row, 'details' => json_decode($row->details ?? '[]', true)]);
    }

    public function saya(Request $request): View
    {
        $emp = $request->user()->employee?->id ?? 0;
        $slips = DB::table('payroll_items as i')->join('payroll_periods as p', 'p.id', '=', 'i.payroll_period_id')
            ->where('i.employee_id', $emp)->whereIn('p.status', ['approved', 'paid'])->orderByDesc('p.year')->orderByDesc('p.month')->get(['i.*', 'p.year', 'p.month', 'p.status']);

        return view('payroll.saya', ['page' => config('menu.slip-saya'), 'slips' => $slips]);
    }

    private function period(int $id): object
    {
        return DB::table('payroll_periods')->find($id) ?? abort(404);
    }

    private function move(object $period, string $status, array $extra, string $action, ?string $note = null): void
    {
        DB::table('payroll_periods')->where('id', $period->id)->update(['status' => $status, 'updated_at' => now()] + $extra);
        AuditLog::note($action, 'payroll_periods', $period->id, ['status' => $period->status], ['status' => $status], $note);
    }

    public static function statusLabel(string $s): string
    {
        return Labels::status($s);
    }
}

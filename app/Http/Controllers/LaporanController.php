<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Support\Labels;
use App\Support\Payroll;
use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LaporanController extends Controller
{
    public function operasional(Request $request)
    {
        return $this->render($request, 'laporan');
    }

    public function gaji(Request $request)
    {
        return $this->render($request, 'laporan-gaji');
    }

    private function render(Request $request, string $slug)
    {
        $page = config("menu.$slug");
        $user = $request->user();
        $index = max(0, min((int) $request->query('jenis', 0), count($page['reports']) - 1));
        $from = $this->date($request->query('dari'), now()->startOfMonth());
        $to = $this->date($request->query('sampai'), now());
        $aggregate = $user->role === Role::Komisaris;
        $ids = $aggregate ? null : Scope::employeeIds($user);

        [$headers, $rows] = $slug === 'laporan'
            ? $this->operasionalData($index, $from, $to, $ids, $aggregate)
            : $this->gajiData($index, $from, $to, $aggregate);

        $title = $page['reports'][$index];
        $format = $request->query('format');

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($headers, $rows) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $headers, ';');
                foreach ($rows as $r) {
                    fputcsv($out, $r, ';');
                }
                fclose($out);
            }, str_replace(' ', '-', strtolower($title)).'-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return view($format === 'cetak' ? 'pages.laporan-cetak' : 'pages.laporan', compact('page', 'slug', 'index', 'from', 'to', 'headers', 'rows', 'title', 'aggregate'));
    }

    private function operasionalData(int $index, Carbon $from, Carbon $to, ?array $ids, bool $aggregate): array
    {
        $f = $from->toDateString();
        $t = $to->toDateString();
        $lim = fn ($q, $col) => $ids === null ? $q : $q->whereIn($col, $ids);

        switch ($index) {
            case 0: // Karyawan
                $q = $lim(DB::table('employees as e'), 'e.id');

                if ($aggregate) {
                    return [['Status', 'Jumlah'], $q->selectRaw('e.employment_status as st, count(*) as n')->groupBy('e.employment_status')->get()->map(fn ($r) => [ucfirst($r->st), $r->n])->all()];
                }

                return [['Kode', 'Nama', 'Jabatan', 'Status', 'Bergabung'], $q->orderBy('e.name')->get(['e.employee_code', 'e.name', 'e.position', 'e.employment_status', 'e.join_date'])
                    ->map(fn ($r) => [$r->employee_code, $r->name, $r->position, ucfirst($r->employment_status), $this->d($r->join_date)])->all()];

            case 1: // Penempatan
                $q = $lim(DB::table('assignments as a')->join('employees as e', 'e.id', '=', 'a.employee_id')->join('work_locations as l', 'l.id', '=', 'a.work_location_id')->where('a.status', 'aktif'), 'a.employee_id');

                if ($aggregate) {
                    return [['Lokasi', 'Karyawan Aktif'], $q->selectRaw('l.name, count(*) as n')->groupBy('l.name')->orderBy('l.name')->get()->map(fn ($r) => [$r->name, $r->n])->all()];
                }

                return [['Karyawan', 'Lokasi', 'Mulai', 'Selesai'], $q->orderBy('l.name')->orderBy('e.name')->get(['e.name as en', 'l.name as ln', 'a.start_date', 'a.end_date'])
                    ->map(fn ($r) => [$r->en, $r->ln, $this->d($r->start_date), $this->d($r->end_date)])->all()];

            case 2: // Absensi
            case 3: // Keterlambatan
                $q = $lim(DB::table('attendances as t')->join('schedules as s', 's.id', '=', 't.schedule_id')->join('employees as e', 'e.id', '=', 't.employee_id')->join('work_locations as l', 'l.id', '=', 's.work_location_id')
                    ->whereBetween('s.work_date', [$f, $t]), 't.employee_id');
                $late = $index === 3;
                $late && $q->where('t.late_minutes', '>', 0);

                if ($aggregate) {
                    return [['Lokasi', $late ? 'Jumlah Keterlambatan' : 'Hadir', $late ? 'Total Menit' : 'Tanpa Keterangan'],
                        $q->selectRaw($late ? 'l.name, count(*) a, sum(t.late_minutes) b' : "l.name, sum(t.status='hadir') a, sum(t.status='absen') b")->groupBy('l.name')->orderBy('l.name')->get()->map(fn ($r) => [$r->name, (int) $r->a, (int) $r->b])->all()];
                }

                return [['Tanggal', 'Nama', 'Lokasi', 'Check-in', 'Check-out', 'Terlambat (menit)', 'Status', 'Verifikasi'],
                    $q->orderBy('s.work_date')->orderBy('e.name')->get(['s.work_date', 'e.name', 'l.name as ln', 't.check_in_at', 't.check_out_at', 't.late_minutes', 't.status', 't.verification_status'])
                        ->map(fn ($r) => [$this->d($r->work_date), $r->name, $r->ln, $r->check_in_at ? substr($r->check_in_at, 11, 5) : '-', $r->check_out_at ? substr($r->check_out_at, 11, 5) : '-', $r->late_minutes, Labels::status($r->status), Labels::status($r->verification_status)])->all()];

            case 4: // Izin
                $q = $lim(DB::table('leave_requests as t')->join('employees as e', 'e.id', '=', 't.employee_id')->where('t.start_date', '<=', $t)->where('t.end_date', '>=', $f), 't.employee_id');

                if ($aggregate) {
                    return [['Kategori', 'Jumlah'], $q->selectRaw('t.category, count(*) n')->groupBy('t.category')->get()->map(fn ($r) => [Labels::category($r->category), $r->n])->all()];
                }

                return [['Karyawan', 'Kategori', 'Mulai', 'Selesai', 'Status'], $q->orderBy('t.start_date')->get(['e.name', 't.category', 't.start_date', 't.end_date', 't.status'])
                    ->map(fn ($r) => [$r->name, Labels::category($r->category), $this->d($r->start_date), $this->d($r->end_date), Labels::status($r->status)])->all()];

            default: // Lembur & back-up
                $ot = $lim(DB::table('overtimes as t')->join('employees as e', 'e.id', '=', 't.employee_id')->whereBetween('t.work_date', [$f, $t]), 't.employee_id');
                $bk = $lim(DB::table('backup_assignments as t')->join('employees as e', 'e.id', '=', 't.employee_id')->join('work_locations as b', 'b.id', '=', 't.to_location_id')->whereBetween('t.work_date', [$f, $t]), 't.employee_id');

                if ($aggregate) {
                    return [['Jenis', 'Status', 'Jumlah'], collect($ot->selectRaw('t.status, count(*) n')->groupBy('t.status')->get())->map(fn ($r) => ['Lembur', Labels::status($r->status), $r->n])
                        ->merge($bk->selectRaw('t.status, count(*) n')->groupBy('t.status')->get()->map(fn ($r) => ['Back-up', Labels::status($r->status), $r->n]))->all()];
                }

                return [['Jenis', 'Tanggal', 'Karyawan', 'Keterangan', 'Status'],
                    $ot->get(['t.work_date', 'e.name', 't.start_time', 't.end_time', 't.status'])->map(fn ($r) => ['Lembur', $this->d($r->work_date), $r->name, substr($r->start_time, 0, 5).'-'.substr($r->end_time, 0, 5), Labels::status($r->status)])
                        ->merge($bk->get(['t.work_date', 'e.name', 'b.name as target', 't.status'])->map(fn ($r) => ['Back-up', $this->d($r->work_date), $r->name, 'Ke '.$r->target, Labels::status($r->status)]))->all()];
        }
    }

    private function gajiData(int $index, Carbon $from, Carbon $to, bool $aggregate): array
    {
        $q = DB::table('payroll_items as i')->join('payroll_periods as p', 'p.id', '=', 'i.payroll_period_id')->join('employees as e', 'e.id', '=', 'i.employee_id')
            ->whereIn('p.status', ['approved', 'paid'])->whereRaw('(p.year * 100 + p.month) between ? and ?', [$from->format('Ym'), $to->format('Ym')]);
        $rp = fn ($v) => Labels::rupiah($v);

        if ($aggregate || $index === 0) {
            return [['Periode', 'Karyawan', 'Pendapatan', 'Potongan', 'Gaji Bersih'],
                $q->selectRaw('p.year, p.month, count(*) n, sum(i.gross) g, sum(i.total_deduction) d, sum(i.net) b')->groupBy('p.year', 'p.month')->orderBy('p.year')->orderBy('p.month')->get()
                    ->map(fn ($r) => [Payroll::monthName($r->month).' '.$r->year, $r->n, $rp($r->g), $rp($r->d), $rp($r->b)])->all()];
        }

        if ($index === 1) {
            return [['Periode', 'Karyawan', 'Absen', 'Izin', 'Terlambat', 'Pulang Awal', 'Manual'],
                $q->orderBy('p.year')->orderBy('p.month')->orderBy('e.name')->get(['p.year', 'p.month', 'e.name', 'i.absence_deduction', 'i.permission_deduction', 'i.late_deduction', 'i.early_deduction', 'i.manual_deduction'])
                    ->map(fn ($r) => [Payroll::monthName($r->month).' '.$r->year, $r->name, $rp($r->absence_deduction), $rp($r->permission_deduction), $rp($r->late_deduction), $rp($r->early_deduction), $rp($r->manual_deduction)])->all()];
        }

        return [['Periode', 'Karyawan', 'Tunjangan Variabel', 'Lembur', 'Transport'],
            $q->orderBy('p.year')->orderBy('p.month')->orderBy('e.name')->get(['p.year', 'p.month', 'e.name', 'i.variable_allowance', 'i.overtime_amount', 'i.transport_amount'])
                ->map(fn ($r) => [Payroll::monthName($r->month).' '.$r->year, $r->name, $rp($r->variable_allowance), $rp($r->overtime_amount), $rp($r->transport_amount)])->all()];
    }

    private function date(?string $value, Carbon $default): Carbon
    {
        return $value && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? Carbon::parse($value) : $default->copy();
    }

    private function d(?string $v): string
    {
        return $v ? Carbon::parse($v)->format('d/m/Y') : '-';
    }
}

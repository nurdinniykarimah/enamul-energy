<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Perhitungan gaji bulanan. Seluruh rumus mengikuti Spesifikasi Final v1.1 (bagian aturan gaji):
 * upah sejam lembur = (pokok + tunjangan tetap) / 173; jam ke-1 = 1,5x, berikutnya 2x;
 * upah harian = upah tetap / 21 (pola 5 hari) atau / 25 (pola 6 hari);
 * absen tanpa keterangan = 1,00x harian; izin dengan pengganti = 0,50x harian;
 * terlambat/pulang awal = upah tetap / menit kerja terjadwal sebulan x menit.
 * Tidak ada nominal yang dikarang: nilai uang berasal dari Profil Gaji dan Tarif Transport yang diisi Keuangan.
 */
class Payroll
{
    public const HOURS_DIVISOR = 173;

    public static function profile(int $employeeId, Carbon $from, Carbon $to): ?object
    {
        return DB::table('salary_profiles')->where('employee_id', $employeeId)
            ->where('effective_from', '<=', $to->toDateString())
            ->where(fn ($q) => $q->whereNull('effective_to')->orWhere('effective_to', '>=', $from->toDateString()))
            ->orderByDesc('effective_from')->first();
    }

    /** Hitung ulang seluruh item sebuah periode. Mengembalikan jumlah karyawan terhitung. */
    public static function calculate(object $period): int
    {
        $from = Carbon::create($period->year, $period->month, 1)->startOfDay();
        $to = $from->copy()->endOfMonth();
        $count = 0;

        DB::transaction(function () use ($period, $from, $to, &$count) {
            $manual = DB::table('payroll_items')->where('payroll_period_id', $period->id)->get()->keyBy('employee_id');
            DB::table('payroll_items')->where('payroll_period_id', $period->id)->delete();

            $employees = DB::table('employees')->where('join_date', '<=', $to->toDateString())
                ->where(fn ($q) => $q->where('is_active', true)->orWhereIn('id', DB::table('schedules')->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->select('employee_id')))
                ->orderBy('name')->get(['id', 'name']);

            foreach ($employees as $e) {
                $row = self::item($e, $from, $to);

                if ($row === null) {
                    continue;
                }

                $old = $manual->get($e->id);
                $row['manual_deduction'] = $old->manual_deduction ?? 0;
                $row['manual_note'] = $old->manual_note ?? null;
                $row['total_deduction'] += $row['manual_deduction'];
                $row['net'] = $row['gross'] - $row['total_deduction'];

                DB::table('payroll_items')->insert($row + ['payroll_period_id' => $period->id, 'created_at' => now(), 'updated_at' => now()]);
                $count++;
            }

            DB::table('payroll_periods')->where('id', $period->id)->update(['status' => 'calculated', 'calculated_at' => now(), 'updated_at' => now()]);
        });

        return $count;
    }

    private static function item(object $e, Carbon $from, Carbon $to): ?array
    {
        $profile = self::profile($e->id, $from, $to);
        $schedules = DB::table('schedules as s')->leftJoin('attendances as a', 'a.schedule_id', '=', 's.id')
            ->where('s.employee_id', $e->id)->whereBetween('s.work_date', [$from->toDateString(), $to->toDateString()])
            ->get(['s.id', 's.work_date', 's.start_time', 's.end_time', 'a.status', 'a.verification_status', 'a.late_minutes', 'a.early_leave_minutes']);

        $warnings = [];

        if (! $profile) {
            if ($schedules->isEmpty()) {
                return null;
            }

            return self::empty($e->id, ['Profil gaji belum diisi Keuangan; komponen gaji belum dihitung.']);
        }

        $fixed = (float) $profile->base_salary + (float) $profile->fixed_allowance;
        $divisor = $profile->work_pattern == 6 ? 25 : 21;
        $daily = $fixed / $divisor;
        $hourly = $fixed / self::HOURS_DIVISOR;

        $minutes = $schedules->sum(fn ($s) => max(0, self::span($s->work_date, $s->start_time, $s->end_time)));
        $perMinute = $minutes > 0 ? $fixed / $minutes : 0;

        $leaves = DB::table('leave_requests')->where('employee_id', $e->id)->where('status', 'disetujui')
            ->where('start_date', '<=', $to->toDateString())->where('end_date', '>=', $from->toDateString())->get();
        $replaced = DB::table('replacements')->where('employee_id', $e->id)->where('verification_status', 'terverifikasi')
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->pluck('work_date')->map(fn ($d) => substr($d, 0, 10))->all();

        $absentDays = [];
        $permitDays = [];
        $unruled = 0;
        $late = 0;
        $early = 0;

        foreach ($schedules->groupBy('work_date') as $date => $items) {
            $date = substr($date, 0, 10);
            $present = $items->contains(fn ($s) => $s->status === 'hadir' && $s->verification_status === 'terverifikasi');
            $onLeave = $leaves->contains(fn ($l) => $l->start_date <= $date && $l->end_date >= $date);

            foreach ($items as $s) {
                if ($s->status === 'hadir' && $s->verification_status === 'terverifikasi') {
                    $late += (int) $s->late_minutes;
                    $early += (int) $s->early_leave_minutes;
                }
            }

            if ($present) {
                continue;
            }

            if ($onLeave) {
                in_array($date, $replaced, true) ? $permitDays[] = $date : $unruled++;
            } elseif ($date < today()->toDateString()) {
                $absentDays[] = $date;
            }
        }

        if ($unruled > 0) {
            $warnings[] = "$unruled hari izin/sakit/cuti tanpa pengganti tidak dipotong karena aturannya belum ditetapkan; mohon konfirmasi kebijakan.";
        }

        $ot = 0.0;

        foreach (DB::table('overtimes')->where('employee_id', $e->id)->where('status', 'terverifikasi')->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->get() as $o) {
            $hours = max(0, self::span($o->work_date, $o->actual_start ?? $o->start_time, $o->actual_end ?? $o->end_time) - (int) $o->actual_break_minutes) / 60;
            $ot += $hourly * (1.5 * min($hours, 1) + 2 * max($hours - 1, 0));
        }

        $transport = 0.0;

        foreach (DB::table('backup_assignments as b')->leftJoin('transport_rates as r', 'r.work_location_id', '=', 'b.to_location_id')
            ->where('b.employee_id', $e->id)->where('b.status', 'terverifikasi')->whereBetween('b.work_date', [$from->toDateString(), $to->toDateString()])
            ->get(['b.work_date', 'r.amount']) as $b) {
            if ($b->amount === null) {
                $warnings[] = 'Tarif transport lokasi tujuan tanggal '.$b->work_date.' belum diatur.';
            } else {
                $transport += (float) $b->amount;
            }
        }

        $row = [
            'employee_id' => $e->id, 'work_pattern' => $profile->work_pattern, 'fixed_monthly' => $fixed,
            'base_amount' => $profile->base_salary + $profile->fixed_allowance, 'variable_allowance' => $profile->variable_allowance,
            'overtime_amount' => round($ot), 'transport_amount' => round($transport),
            'absence_deduction' => round(count($absentDays) * $daily), 'permission_deduction' => round(count($permitDays) * $daily * 0.5),
            'late_deduction' => round($late * $perMinute), 'early_deduction' => round($early * $perMinute),
            'manual_deduction' => 0, 'manual_note' => null,
            'details' => json_encode(['upah_harian' => round($daily), 'upah_sejam' => round($hourly), 'hari_absen' => $absentDays, 'hari_izin_pengganti' => $permitDays, 'menit_terlambat' => $late, 'menit_pulang_awal' => $early, 'menit_terjadwal' => $minutes]),
            'warnings' => $warnings ? json_encode($warnings) : null,
        ];

        $row['gross'] = $row['base_amount'] + $row['variable_allowance'] + $row['overtime_amount'] + $row['transport_amount'];
        $row['total_deduction'] = $row['absence_deduction'] + $row['permission_deduction'] + $row['late_deduction'] + $row['early_deduction'];
        $row['net'] = $row['gross'] - $row['total_deduction'];

        return $row;
    }

    private static function empty(int $employeeId, array $warnings): array
    {
        return [
            'employee_id' => $employeeId, 'work_pattern' => 5, 'fixed_monthly' => 0, 'base_amount' => 0, 'variable_allowance' => 0,
            'overtime_amount' => 0, 'transport_amount' => 0, 'absence_deduction' => 0, 'permission_deduction' => 0, 'late_deduction' => 0,
            'early_deduction' => 0, 'manual_deduction' => 0, 'manual_note' => null, 'gross' => 0, 'total_deduction' => 0, 'net' => 0,
            'details' => null, 'warnings' => json_encode($warnings),
        ];
    }

    private static function span(string $date, string $start, string $end): int
    {
        $a = Carbon::parse(substr($date, 0, 10).' '.$start);
        $b = Carbon::parse(substr($date, 0, 10).' '.$end);

        if ($b->lte($a)) {
            $b->addDay();
        }

        return $a->diffInMinutes($b);
    }

    /** Hal yang harus beres sebelum diajukan ke Direktur. */
    public static function blockers(object $period): array
    {
        $from = Carbon::create($period->year, $period->month, 1)->toDateString();
        $to = Carbon::create($period->year, $period->month, 1)->endOfMonth()->toDateString();
        $out = [];

        $n = DB::table('attendances as a')->join('schedules as s', 's.id', '=', 'a.schedule_id')->whereBetween('s.work_date', [$from, $to])
            ->where('a.status', 'hadir')->whereIn('a.verification_status', ['menunggu', 'pengecualian'])->count();
        $n && $out[] = "$n absensi belum diverifikasi Supervisor.";

        $n = DB::table('attendance_corrections as c')->join('attendances as a', 'a.id', '=', 'c.attendance_id')->join('schedules as s', 's.id', '=', 'a.schedule_id')
            ->whereBetween('s.work_date', [$from, $to])->where('c.status', 'like', 'menunggu_%')->count();
        $n && $out[] = "$n koreksi absensi belum diputuskan.";

        $n = DB::table('leave_requests')->whereIn('status', ['menunggu_leader', 'menunggu_supervisor'])->where('start_date', '<=', $to)->where('end_date', '>=', $from)->count();
        $n && $out[] = "$n pengajuan izin belum diputuskan.";

        $n = DB::table('overtimes')->whereBetween('work_date', [$from, $to])->whereNotIn('status', ['terverifikasi', 'ditolak', 'dibatalkan'])->count();
        $n && $out[] = "$n lembur belum selesai diverifikasi.";

        $n = DB::table('backup_assignments')->whereBetween('work_date', [$from, $to])->whereNotIn('status', ['terverifikasi', 'ditolak', 'dibatalkan'])->count();
        $n && $out[] = "$n transport back-up belum dikonfirmasi.";

        $n = DB::table('payroll_items')->where('payroll_period_id', $period->id)->where('fixed_monthly', 0)->count();
        $n && $out[] = "$n karyawan belum memiliki profil gaji.";

        return $out;
    }

    public static function monthName(int $month): string
    {
        return Carbon::create(2000, $month, 1)->translatedFormat('F');
    }
}

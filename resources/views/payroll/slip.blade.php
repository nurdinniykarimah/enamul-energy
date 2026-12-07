<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Slip Gaji {{ $i->name }} - {{ \App\Support\Payroll::monthName($period->month) }} {{ $period->year }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@media print { .no-print { display: none !important; } body { background: #fff; } }</style>
</head>
<body>
@php $rp = fn ($v) => \App\Support\Labels::rupiah($v); @endphp
<div class="container py-4" style="max-width:760px">
    <div class="no-print mb-3 d-flex gap-2"><button class="btn btn-primary btn-sm" onclick="window.print()">Cetak</button></div>
    <div class="card border-0 shadow-sm"><div class="card-body p-4">
        <h1 class="h5 mb-0">{{ \App\Support\Setting::get('company_name') }}</h1>
        <div class="text-secondary mb-3">Slip Gaji {{ \App\Support\Payroll::monthName($period->month) }} {{ $period->year }}</div>
        <div class="row mb-3 small"><div class="col-6">Nama: <strong>{{ $i->name }}</strong><br>Kode: {{ $i->employee_code }}</div><div class="col-6">Jabatan: {{ $i->position ?? '-' }}<br>Status periode: {{ \App\Support\Labels::status($period->status) }}</div></div>
        <table class="table table-sm">
            <tr class="table-light"><th colspan="2">Pendapatan</th></tr>
            <tr><td>Gaji pokok + tunjangan tetap</td><td class="text-end">{{ $rp($i->base_amount) }}</td></tr>
            <tr><td>Tunjangan variabel</td><td class="text-end">{{ $rp($i->variable_allowance) }}</td></tr>
            <tr><td>Lembur</td><td class="text-end">{{ $rp($i->overtime_amount) }}</td></tr>
            <tr><td>Transport back-up</td><td class="text-end">{{ $rp($i->transport_amount) }}</td></tr>
            <tr class="fw-semibold"><td>Total pendapatan</td><td class="text-end">{{ $rp($i->gross) }}</td></tr>
            <tr class="table-light"><th colspan="2">Potongan</th></tr>
            <tr><td>Absen tanpa keterangan ({{ count($details['hari_absen'] ?? []) }} hari)</td><td class="text-end">{{ $rp($i->absence_deduction) }}</td></tr>
            <tr><td>Izin dengan pengganti ({{ count($details['hari_izin_pengganti'] ?? []) }} hari)</td><td class="text-end">{{ $rp($i->permission_deduction) }}</td></tr>
            <tr><td>Terlambat ({{ $details['menit_terlambat'] ?? 0 }} menit)</td><td class="text-end">{{ $rp($i->late_deduction) }}</td></tr>
            <tr><td>Pulang awal ({{ $details['menit_pulang_awal'] ?? 0 }} menit)</td><td class="text-end">{{ $rp($i->early_deduction) }}</td></tr>
            <tr><td>Potongan lain {{ $i->manual_note ? '('.$i->manual_note.')' : '' }}</td><td class="text-end">{{ $rp($i->manual_deduction) }}</td></tr>
            <tr class="fw-semibold"><td>Total potongan</td><td class="text-end">{{ $rp($i->total_deduction) }}</td></tr>
            <tr class="table-primary fw-bold"><td>Gaji bersih</td><td class="text-end">{{ $rp($i->net) }}</td></tr>
        </table>
    </div></div>
</div>
</body>
</html>

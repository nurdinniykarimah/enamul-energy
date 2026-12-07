@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')
    @php
        $rp = fn ($v) => \App\Support\Labels::rupiah($v);
        $keu = auth()->user()->role === \App\Enums\Role::Keuangan;
        $dir = auth()->user()->role === \App\Enums\Role::Direktur;
        $st = $period->status;
        $editable = in_array($st, ['calculated', 'reopened'], true);
    @endphp

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body d-flex flex-wrap gap-2 align-items-center">
            <div>
                <div class="h5 mb-0">{{ \App\Support\Payroll::monthName($period->month) }} {{ $period->year }}</div>
                <span class="badge text-bg-{{ \App\Support\Labels::STATUS[$st][1] ?? 'secondary' }}">{{ \App\Support\Labels::status($st) }}</span>
                @if ($period->reopen_reason)<div class="small text-danger mt-1">Catatan: {{ $period->reopen_reason }}</div>@endif
                @if ($period->paid_at)<div class="small text-secondary">Dibayar {{ \Carbon\Carbon::parse($period->paid_at)->format('d/m/Y') }} {{ $period->payment_ref ? '('.$period->payment_ref.')' : '' }}</div>@endif
            </div>
            <div class="ms-auto d-flex flex-wrap gap-2">
                <a href="{{ route('penggajian.csv', $period->id) }}" class="btn btn-sm btn-outline-secondary">Ekspor CSV</a>
                @if ($keu && in_array($st, ['draft', 'calculated', 'reopened'], true))
                    <form method="POST" action="{{ route('penggajian.hitung', $period->id) }}">@csrf<button class="btn btn-sm btn-primary">Hitung Gaji</button></form>
                @endif
                @if ($keu && $editable)
                    <form method="POST" action="{{ route('penggajian.ajukan', $period->id) }}">@csrf<button class="btn btn-sm btn-success" @disabled($items->isEmpty())>Ajukan ke Direktur</button></form>
                @endif
                @if ($dir && $st === 'review')
                    <form method="POST" action="{{ route('penggajian.setujui', $period->id) }}">@csrf<button class="btn btn-sm btn-success">Setujui</button></form>
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#boxTolak">Kembalikan</button>
                @endif
                @if ($keu && $st === 'approved')
                    <button class="btn btn-sm btn-success" data-bs-toggle="collapse" data-bs-target="#boxBayar">Tandai Dibayar</button>
                @endif
                @if ($dir && in_array($st, ['approved', 'paid'], true))
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#boxBuka">Buka Ulang</button>
                @endif
            </div>
        </div>

        <div class="collapse border-top p-3" id="boxTolak">
            <form method="POST" action="{{ route('penggajian.tolak', $period->id) }}" class="d-flex gap-2">@csrf
                <input name="note" class="form-control" placeholder="Alasan pengembalian (wajib)" required minlength="3"><button class="btn btn-danger">Kembalikan</button></form>
        </div>
        <div class="collapse border-top p-3" id="boxBayar">
            <form method="POST" action="{{ route('penggajian.bayar', $period->id) }}" class="row g-2">@csrf
                <div class="col-auto"><input type="date" name="paid_at" value="{{ now()->toDateString() }}" class="form-control" required></div>
                <div class="col-auto"><input name="payment_ref" class="form-control" placeholder="Referensi pembayaran (opsional)" maxlength="60"></div>
                <div class="col-auto"><button class="btn btn-success">Simpan</button></div></form>
        </div>
        <div class="collapse border-top p-3" id="boxBuka">
            <form method="POST" action="{{ route('penggajian.buka-ulang', $period->id) }}" class="d-flex gap-2">@csrf
                <input name="note" class="form-control" placeholder="Alasan membuka ulang (wajib)" required minlength="5"><button class="btn btn-danger">Buka Ulang</button></form>
        </div>
    </div>

    @foreach ($blockers as $b)<div class="alert alert-warning py-2 mb-2 small">{{ $b }}</div>@endforeach
    @error('ajukan')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="alert alert-secondary py-2 small">Rumus mengikuti Spesifikasi Final v1.1 (lihat Komponen &amp; Aturan Gaji). Nominal berasal dari Profil Gaji dan Tarif Transport yang diisi Keuangan.</div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 small">
                <thead class="table-light"><tr><th>Karyawan</th><th class="text-end">Gaji Tetap</th><th class="text-end">Variabel</th><th class="text-end">Lembur</th><th class="text-end">Transport</th><th class="text-end">Pot. Absen</th><th class="text-end">Pot. Izin</th><th class="text-end">Pot. Telat/Awal</th><th class="text-end">Pot. Manual</th><th class="text-end">Gaji Bersih</th><th></th></tr></thead>
                <tbody>
                    @forelse ($items as $i)
                        <tr>
                            <td>{{ $i->name }}<div class="text-secondary">{{ $i->employee_code }}</div>
                                @foreach (json_decode($i->warnings ?? '[]', true) as $w)<div class="text-warning-emphasis">⚠ {{ $w }}</div>@endforeach</td>
                            <td class="text-end">{{ $rp($i->base_amount) }}</td><td class="text-end">{{ $rp($i->variable_allowance) }}</td>
                            <td class="text-end">{{ $rp($i->overtime_amount) }}</td><td class="text-end">{{ $rp($i->transport_amount) }}</td>
                            <td class="text-end">{{ $rp($i->absence_deduction) }}</td><td class="text-end">{{ $rp($i->permission_deduction) }}</td>
                            <td class="text-end">{{ $rp($i->late_deduction + $i->early_deduction) }}</td>
                            <td class="text-end">
                                @if ($keu && $editable)
                                    <form method="POST" action="{{ route('penggajian.potongan', [$period->id, $i->id]) }}" class="d-flex gap-1">@csrf
                                        <input type="number" step="1" min="0" name="manual_deduction" value="{{ (int) $i->manual_deduction }}" class="form-control form-control-sm" style="width:100px" aria-label="Potongan manual">
                                        <input name="manual_note" value="{{ $i->manual_note }}" class="form-control form-control-sm" style="width:120px" placeholder="Catatan" maxlength="200">
                                        <button class="btn btn-sm btn-outline-primary">OK</button></form>
                                @else
                                    {{ $rp($i->manual_deduction) }}@if ($i->manual_note)<div class="text-secondary">{{ $i->manual_note }}</div>@endif
                                @endif
                            </td>
                            <td class="text-end fw-semibold">{{ $rp($i->net) }}</td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('penggajian.slip', [$period->id, $i->id]) }}" target="_blank" rel="noopener">Slip</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="11" class="text-center text-secondary py-5">Belum dihitung. Klik "Hitung Gaji".</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

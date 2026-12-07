@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')
    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Periode</th><th class="text-end">Total Pendapatan</th><th class="text-end">Total Potongan</th><th class="text-end">Gaji Bersih</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @forelse ($slips as $s)
                        <tr>
                            <td>{{ \App\Support\Payroll::monthName($s->month) }} {{ $s->year }}</td>
                            <td class="text-end">{{ \App\Support\Labels::rupiah($s->gross) }}</td>
                            <td class="text-end">{{ \App\Support\Labels::rupiah($s->total_deduction) }}</td>
                            <td class="text-end fw-semibold">{{ \App\Support\Labels::rupiah($s->net) }}</td>
                            <td><span class="badge text-bg-{{ \App\Support\Labels::STATUS[$s->status][1] ?? 'secondary' }}">{{ \App\Support\Labels::status($s->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('penggajian.slip', [$s->payroll_period_id, $s->id]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">Lihat Slip</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada slip gaji yang diterbitkan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

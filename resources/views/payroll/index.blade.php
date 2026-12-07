@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @if (auth()->user()->accessTo('penggajian') === 'kelola')
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <form method="POST" action="{{ route('penggajian.store') }}" class="row g-2 align-items-end">
                    @csrf
                    <div class="col-auto"><label class="form-label" for="month">Bulan</label>
                        <select name="month" id="month" class="form-select">
                            @foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected(old('month', now()->month) == $m)>{{ \App\Support\Payroll::monthName($m) }}</option>@endforeach
                        </select></div>
                    <div class="col-auto"><label class="form-label" for="year">Tahun</label><input type="number" name="year" id="year" value="{{ old('year', now()->year) }}" class="form-control" style="width:110px"></div>
                    <div class="col-auto"><button class="btn btn-primary">Buat Periode</button></div>
                </form>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light"><tr><th>Periode</th><th>Karyawan</th><th class="text-end">Total Gaji Bersih</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($periods as $p)
                        <tr>
                            <td>{{ \App\Support\Payroll::monthName($p->month) }} {{ $p->year }}</td>
                            <td>{{ $p->employees }}</td>
                            <td class="text-end">{{ \App\Support\Labels::rupiah($p->total_net) }}</td>
                            <td><span class="badge text-bg-{{ \App\Support\Labels::STATUS[$p->status][1] ?? 'secondary' }}">{{ \App\Support\Labels::status($p->status) }}</span></td>
                            <td class="text-end"><a href="{{ route('penggajian.show', $p->id) }}" class="btn btn-sm btn-outline-primary">Buka</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada periode gaji.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

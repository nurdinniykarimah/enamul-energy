@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm mb-3">
        <form method="GET" action="{{ route($slug) }}" class="card-body row g-3">
            <div class="col-md-4"><label class="form-label" for="jenis">Jenis laporan</label>
                <select id="jenis" name="jenis" class="form-select">@foreach ($page['reports'] as $i => $r)<option value="{{ $i }}" @selected($i === $index)>{{ $r }}</option>@endforeach</select></div>
            <div class="col-md-3"><label class="form-label" for="dari">Dari tanggal</label><input id="dari" name="dari" type="date" value="{{ $from->toDateString() }}" class="form-control"></div>
            <div class="col-md-3"><label class="form-label" for="sampai">Sampai tanggal</label><input id="sampai" name="sampai" type="date" value="{{ $to->toDateString() }}" class="form-control"></div>
            <div class="col-md-2 d-flex align-items-end"><button class="btn btn-primary w-100">Tampilkan</button></div>
        </form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-semibold">{{ $title }}</span>
            @if ($aggregate)<span class="badge text-bg-light border">Ringkasan agregat</span>@endif
            <div class="ms-auto d-flex gap-2">
                <a class="btn btn-sm btn-outline-secondary" href="{{ route($slug, request()->query() + ['jenis' => $index, 'format' => 'csv']) }}">Ekspor CSV</a>
                <a class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener" href="{{ route($slug, request()->query() + ['jenis' => $index, 'format' => 'cetak']) }}">Cetak</a>
            </div>
        </div>
        @include('pages.laporan-tabel')
    </div>
@endsection

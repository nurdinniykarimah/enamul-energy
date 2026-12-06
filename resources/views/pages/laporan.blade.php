@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="jenis">Jenis laporan</label>
                    <select id="jenis" class="form-select">
                        @foreach ($page['reports'] as $report)
                            <option>{{ $report }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="dari">Dari tanggal</label>
                    <input id="dari" type="date" class="form-control">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="sampai">Sampai tanggal</label>
                    <input id="sampai" type="date" class="form-control">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button class="btn btn-primary w-100" disabled>Tampilkan</button>
                </div>
            </div>
            <div class="text-center text-secondary py-5">Laporan tersedia setelah modul datanya selesai.</div>
            <div class="text-end">
                <button class="btn btn-outline-secondary btn-sm" disabled>Unduh PDF</button>
                <button class="btn btn-outline-secondary btn-sm" disabled>Unduh Excel</button>
            </div>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="perusahaan">Nama perusahaan</label>
                <input id="perusahaan" class="form-control" value="PT Enamul Energy Utama" disabled>
            </div>
            <div class="mb-3">
                <label class="form-label" for="zona">Zona waktu</label>
                <input id="zona" class="form-control" value="{{ config('app.timezone') }}" disabled>
            </div>
            <button class="btn btn-primary" disabled>Simpan (belum aktif)</button>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @php
        $bisaIsi = isset($page['fields']) && in_array($access, ['kelola', 'ajukan'], true);
    @endphp

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            @if ($paginator)
                <form method="GET" action="{{ route($slug) }}" class="d-flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Cari..." aria-label="Cari">
                    @if ($hasDate)
                        <input type="date" name="tanggal" value="{{ $date }}" class="form-control form-control-sm w-auto" aria-label="Filter tanggal">
                    @endif
                    <button class="btn btn-sm btn-outline-primary">Terapkan</button>
                    <a href="{{ route($slug) }}" class="btn btn-sm btn-light">Reset</a>
                </form>
            @endif

            <div class="ms-auto d-flex gap-2 align-items-center">
                <span class="badge text-bg-light border">Akses: {{ ucfirst($access) }}</span>
                @if ($access === 'verifikasi')
                    <button class="btn btn-sm btn-outline-primary" disabled>Verifikasi</button>
                @endif
                @if ($bisaIsi)
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalForm">
                        {{ $access === 'ajukan' ? 'Ajukan' : 'Tambah' }}
                    </button>
                @endif
            </div>
        </div>

        @include('partials.table', ['columns' => $page['columns'], 'rows' => $rows])

        @if ($paginator && $paginator->hasPages())
            <div class="card-footer bg-white">{{ $paginator->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>

    @if ($bisaIsi)
        <div class="modal fade" id="modalForm" tabindex="-1" aria-labelledby="judulForm" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="judulForm">Formulir {{ $page['title'] }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-info small">Pratinjau formulir. Data belum disimpan.</div>
                        @foreach ($page['fields'] as $i => $field)
                            <div class="mb-3">
                                <label class="form-label" for="f{{ $i }}">{{ $field[0] }}</label>
                                @if ($field[1] === 'textarea')
                                    <textarea id="f{{ $i }}" class="form-control" rows="3"></textarea>
                                @elseif ($field[1] === 'select')
                                    <select id="f{{ $i }}" class="form-select">
                                        <option value="">Pilih...</option>
                                        @foreach ($field[2] as $option)
                                            <option>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input id="f{{ $i }}" type="{{ $field[1] }}" class="form-control" autocomplete="off">
                                @endif
                            </div>
                        @endforeach
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-primary" disabled>Simpan (belum aktif)</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

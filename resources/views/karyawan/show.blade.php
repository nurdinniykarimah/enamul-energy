@extends('layouts.app')

@section('title', $employee->name)

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-semibold">{{ $employee->name }}</span>
            <span class="badge {{ $employee->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('karyawan') }}" class="btn btn-sm btn-light">Kembali</a>
                @if ($canManage)
                    <a href="{{ route('karyawan.edit', $employee) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <button type="button" class="btn btn-sm {{ $employee->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}" data-bs-toggle="modal" data-bs-target="#modalStatus">
                        {{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                @endif
            </div>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">ID Karyawan</dt><dd class="col-sm-9">{{ $employee->employee_code }}</dd>
                <dt class="col-sm-3">Jabatan</dt><dd class="col-sm-9">{{ $employee->position }}</dd>
                <dt class="col-sm-3">Tanggal bergabung</dt><dd class="col-sm-9">{{ $employee->join_date->translatedFormat('d F Y') }}</dd>
                @if ($showContacts)
                    <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9">{{ $employee->phone ?: '-' }}</dd>
                    <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9">{{ $employee->address ?: '-' }}</dd>
                    <dt class="col-sm-3">Akun login</dt><dd class="col-sm-9">{{ $employee->user?->email ?? 'Tidak ditautkan' }}</dd>
                @endif
                <dt class="col-sm-3">Riwayat penempatan</dt><dd class="col-sm-9 text-secondary mb-0">Tersedia setelah modul Penempatan selesai.</dd>
            </dl>
        </div>
    </div>

    @if ($canManage)
        <div class="modal fade" id="modalStatus" tabindex="-1" aria-labelledby="judulStatus" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="judulStatus">{{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }} karyawan?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        {{ $employee->name }} akan ditandai {{ $employee->is_active ? 'nonaktif' : 'aktif' }}. Data tidak dihapus, dan status akun login tidak ikut berubah.
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <form method="POST" action="{{ route('karyawan.status', $employee) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-primary">Ya, lanjutkan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

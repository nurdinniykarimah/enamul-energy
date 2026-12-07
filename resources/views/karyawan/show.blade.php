@extends('layouts.app')

@section('title', $employee->name)

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-semibold">{{ $employee->name }}</span>
            <span class="badge {{ $employee->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->is_active ? 'Aktif' : $employee->statusLabel() }}</span>

            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('karyawan') }}" class="btn btn-sm btn-light">Kembali</a>
                @if ($canManage)
                    <a href="{{ route('karyawan.edit', $employee) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalStatus">Ubah Status</button>
                @endif
            </div>
        </div>

        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Status kerja</dt><dd class="col-sm-9">{{ $employee->statusLabel() }}@if ($employee->status_effective_date), berlaku {{ $employee->status_effective_date->translatedFormat('d F Y') }}@endif</dd>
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
                <form class="modal-content" method="POST" action="{{ route('karyawan.status', $employee) }}">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="judulStatus">Ubah status {{ $employee->name }}</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="employment_status">Status kerja</label>
                            <select class="form-select" id="employment_status" name="employment_status" required>
                                @foreach (\App\Models\Employee::STATUSES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('employment_status', $employee->employment_status) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="status_effective_date">Tanggal efektif</label>
                            <input type="date" class="form-control" id="status_effective_date" name="status_effective_date" value="{{ old('status_effective_date', today()->toDateString()) }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label" for="reason">Alasan</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="500" required>{{ old('reason') }}</textarea>
                        </div>
                        <p class="small text-secondary mb-0">Jika bukan Aktif, akun login otomatis tidak bisa dipakai mulai tanggal efektif. Data tidak dihapus.</p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Status</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

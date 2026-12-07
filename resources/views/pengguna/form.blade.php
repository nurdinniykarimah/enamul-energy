@extends('layouts.app')

@section('title', $account->exists ? 'Kelola Akun' : 'Tambah Akun')

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">{{ $account->exists ? 'Data akun' : 'Tambah Akun' }}</div>
        <div class="card-body">
            <form method="POST" action="{{ $account->exists ? route('pengguna.update', $account) : route('pengguna.store') }}">
                @csrf
                @if ($account->exists) @method('PUT') @endif

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="name">Nama</label>
                        <input class="form-control" id="name" name="name" value="{{ old('name', $account->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" class="form-control" id="email" name="email" value="{{ old('email', $account->email) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="role">Peran</label>
                        <select class="form-select" id="role" name="role" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->value }}" @selected(old('role', $account->role->value) === $role->value)>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="employee_id">Data karyawan</label>
                        <select class="form-select" id="employee_id" name="employee_id">
                            <option value="">Tidak ditautkan (akun staf)</option>
                            @foreach ($employees as $employee)
                                <option value="{{ $employee->id }}" @selected((string) old('employee_id', $linked) === (string) $employee->id)>{{ $employee->employee_code }} - {{ $employee->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @unless ($account->exists)
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password awal</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" autocomplete="new-password" required>
                        </div>
                    @endunless
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="{{ route('pengguna') }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>

    @if ($account->exists && ! $account->is(auth()->user()))
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Keamanan akun</div>
            <div class="card-body">
                <form method="POST" action="{{ route('pengguna.password', $account) }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-5">
                        <label class="form-label" for="reset">Password sementara baru</label>
                        <input type="password" class="form-control" id="reset" name="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div class="col-auto"><button class="btn btn-outline-primary">Reset Password</button></div>
                </form>

                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalAkun">
                    {{ $account->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}
                </button>
            </div>
        </div>

        <div class="modal fade" id="modalAkun" tabindex="-1" aria-labelledby="judulAkun" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h6" id="judulAkun">{{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $account->name }}?</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                        <form method="POST" action="{{ route('pengguna.status', $account) }}">
                            @csrf
                            @method('PATCH')
                            <button class="btn btn-primary">Ya, lanjutkan</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

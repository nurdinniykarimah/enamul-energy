@extends('layouts.app')

@section('title', $employee->exists ? 'Ubah Karyawan' : 'Tambah Karyawan')

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">{{ $employee->exists ? 'Ubah Karyawan' : 'Tambah Karyawan' }}</div>
        <div class="card-body">
            <form method="POST" action="{{ $employee->exists ? route('karyawan.update', $employee) : route('karyawan.store') }}">
                @csrf
                @if ($employee->exists) @method('PUT') @endif

                <p class="small text-secondary">ID karyawan: {{ $employee->employee_code ?? 'dibuat otomatis saat disimpan (EE-YYYY-NNNN)' }}</p>

                <div class="row g-3">
                    @foreach ([
                        ['name', 'Nama Lengkap', 'text', true, 'col-12'],
                        ['position', 'Jabatan', 'text', true, 'col-md-4'],
                        ['join_date', 'Tanggal Bergabung', 'date', true, 'col-md-4'],
                        ['phone', 'No. HP', 'tel', false, 'col-md-4'],
                    ] as [$field, $label, $type, $required, $width])
                        <div class="{{ $width }}">
                            <label for="{{ $field }}" class="form-label">{{ $label }} @if ($required)<span class="text-danger">*</span>@endif</label>
                            <input type="{{ $type }}" id="{{ $field }}" name="{{ $field }}"
                                   value="{{ old($field, $field === 'join_date' ? $employee->join_date?->format('Y-m-d') : $employee->$field) }}"
                                   class="form-control @error($field) is-invalid @enderror" @required($required)>
                            @error($field) <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    @endforeach

                    <div class="col-12">
                        <label for="address" class="form-label">Alamat</label>
                        <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $employee->address) }}</textarea>
                        @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-8">
                        <label for="user_id" class="form-label">Akun Login</label>
                        <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror">
                            <option value="">Tidak ditautkan</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}" @selected((string) old('user_id', $employee->user_id) === (string) $user->id)>
                                    {{ $user->name }} ({{ $user->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <div class="mt-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ $employee->exists ? route('karyawan.show', $employee) : route('karyawan') }}" class="btn btn-light">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection

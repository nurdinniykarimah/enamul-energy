@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2">
            <form method="GET" action="{{ route('karyawan') }}" class="d-flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Cari ID, nama, jabatan" aria-label="Cari">
                <select name="status" class="form-select form-select-sm w-auto" aria-label="Filter status">
                    <option value="">Semua status</option>
                    <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                    <option value="nonaktif" @selected($status === 'nonaktif')>Nonaktif</option>
                </select>
                <button class="btn btn-sm btn-outline-primary">Terapkan</button>
                <a href="{{ route('karyawan') }}" class="btn btn-sm btn-light">Reset</a>
            </form>

            @if ($canManage)
                <a href="{{ route('karyawan.create') }}" class="btn btn-sm btn-primary ms-auto">Tambah Karyawan</a>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Nama</th>
                        @if ($showContacts) <th>No. HP</th> @endif
                        <th>Jabatan</th>
                        <th>Bergabung</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($employees as $employee)
                        <tr>
                            <td>{{ $employee->employee_code }}</td>
                            <td>{{ $employee->name }}</td>
                            @if ($showContacts) <td>{{ $employee->phone ?: '-' }}</td> @endif
                            <td>{{ $employee->position }}</td>
                            <td class="text-nowrap">{{ $employee->join_date->format('d/m/Y') }}</td>
                            <td><span class="badge {{ $employee->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('karyawan.show', $employee) }}" class="btn btn-sm btn-outline-secondary">Detail</a>
                                @if ($canManage)
                                    <a href="{{ route('karyawan.edit', $employee) }}" class="btn btn-sm btn-outline-primary">Ubah</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $showContacts ? 7 : 6 }}" class="text-center text-secondary py-5">Tidak ada data karyawan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($employees->hasPages())
            <div class="card-footer bg-white">{{ $employees->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection

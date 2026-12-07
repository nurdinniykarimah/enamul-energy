@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    @if ($pending->isNotEmpty() && auth()->user()->accessTo('pengguna') === 'kelola')
        <div class="card border-0 shadow-sm mb-3 border-start border-warning border-4">
            <div class="card-header bg-white fw-semibold">Pendaftaran Menunggu Persetujuan <span class="badge text-bg-warning">{{ $pending->count() }}</span></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Nama</th><th>Email</th><th>Mendaftar</th><th style="min-width:420px">Setujui sebagai</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($pending as $p)
                            <tr>
                                <td>{{ $p->name }}</td>
                                <td>{{ $p->email }}</td>
                                <td class="small text-secondary">{{ $p->created_at?->translatedFormat('d M Y H:i') }}</td>
                                <td>
                                    <form method="POST" action="{{ route('pengguna.setujui', $p) }}" class="d-flex flex-wrap gap-2">
                                        @csrf
                                        <select name="role" class="form-select form-select-sm w-auto" required aria-label="Peran">
                                            @foreach ($roles as $r)
                                                <option value="{{ $r->value }}" @selected($r->value === 'karyawan')>{{ $r->label() }}</option>
                                            @endforeach
                                        </select>
                                        <select name="employee_id" class="form-select form-select-sm w-auto" aria-label="Tautkan karyawan">
                                            <option value="">Tanpa tautan karyawan</option>
                                            @foreach ($freeEmployees as $e)
                                                <option value="{{ $e->id }}">{{ $e->name }} ({{ $e->employee_code }})</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-success">Setujui</button>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('pengguna.tolak', $p) }}" onsubmit="return confirm('Tolak pendaftaran ini?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Tolak</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex flex-wrap gap-2">
            <form method="GET" action="{{ route('pengguna') }}" class="d-flex flex-wrap gap-2">
                <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm w-auto" placeholder="Cari nama atau email" aria-label="Cari">
                <select name="peran" class="form-select form-select-sm w-auto" aria-label="Filter peran">
                    <option value="">Semua peran</option>
                    @foreach (\App\Enums\Role::cases() as $case)
                        <option value="{{ $case->value }}" @selected($role === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary">Terapkan</button>
                <a href="{{ route('pengguna') }}" class="btn btn-sm btn-light">Reset</a>
            </form>
            <a href="{{ route('pengguna.create') }}" class="btn btn-sm btn-primary ms-auto">Tambah Akun</a>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th class="text-end">Aksi</th></tr>
                </thead>
                <tbody>
                    @forelse ($users as $account)
                        @php $blocked = $account->isBlocked(); @endphp
                        <tr>
                            <td>{{ $account->name }}</td>
                            <td>{{ $account->email }}</td>
                            <td>{{ $account->role->label() }}</td>
                            <td><span class="badge {{ $blocked ? 'text-bg-secondary' : 'text-bg-success' }}">{{ $blocked ? 'Nonaktif' : 'Aktif' }}</span></td>
                            <td class="text-end">
                                @if (auth()->user()->canManageAccount($account))
                                    <a href="{{ route('pengguna.edit', $account) }}" class="btn btn-sm btn-outline-primary">Kelola</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-secondary py-5">Tidak ada akun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-footer bg-white">{{ $users->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection

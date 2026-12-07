@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white"><form method="GET" class="d-flex gap-2"><input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm w-auto" placeholder="Cari nama atau kode"><button class="btn btn-sm btn-outline-primary">Cari</button></form></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light"><tr><th>Karyawan</th><th class="text-end">Gaji Pokok</th><th class="text-end">Tunj. Tetap</th><th class="text-end">Tunj. Variabel</th><th>Pola</th><th>Berlaku</th>@if ($canEdit)<th></th>@endif</tr></thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr>
                            <td>{{ $r->name }}<div class="text-secondary">{{ $r->employee_code }}</div></td>
                            @if ($r->base_salary !== null)
                                <td class="text-end">{{ \App\Support\Labels::rupiah($r->base_salary) }}</td><td class="text-end">{{ \App\Support\Labels::rupiah($r->fixed_allowance) }}</td><td class="text-end">{{ \App\Support\Labels::rupiah($r->variable_allowance) }}</td>
                                <td>{{ $r->work_pattern }} hari</td><td>{{ \Carbon\Carbon::parse($r->effective_from)->format('d/m/Y') }}</td>
                            @else
                                <td colspan="5" class="text-warning-emphasis">Belum diisi</td>
                            @endif
                            @if ($canEdit)<td class="text-end"><button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#m{{ $r->eid }}">{{ $r->base_salary !== null ? 'Ubah' : 'Isi' }}</button></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($rows->hasPages())<div class="card-footer bg-white">{{ $rows->links('pagination::bootstrap-5') }}</div>@endif
    </div>

    @if ($canEdit)
        @foreach ($rows as $r)
            <div class="modal fade" id="m{{ $r->eid }}" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form method="POST" action="{{ route('profil-gaji.simpan', $r->eid) }}" class="modal-content">@csrf
                <div class="modal-header"><h2 class="modal-title h6">Profil gaji - {{ $r->name }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body row g-2">
                    <div class="col-12"><label class="form-label">Gaji pokok (Rp)</label><input type="number" name="base_salary" min="1" step="1" class="form-control" value="{{ (int) ($r->base_salary ?? 0) ?: '' }}" required></div>
                    <div class="col-6"><label class="form-label">Tunjangan tetap (Rp)</label><input type="number" name="fixed_allowance" min="0" step="1" class="form-control" value="{{ (int) ($r->fixed_allowance ?? 0) }}"></div>
                    <div class="col-6"><label class="form-label">Tunjangan variabel (Rp)</label><input type="number" name="variable_allowance" min="0" step="1" class="form-control" value="{{ (int) ($r->variable_allowance ?? 0) }}"></div>
                    <div class="col-6"><label class="form-label">Pola kerja</label><select name="work_pattern" class="form-select"><option value="5" @selected(($r->work_pattern ?? 5) == 5)>5 hari/minggu</option><option value="6" @selected(($r->work_pattern ?? 5) == 6)>6 hari/minggu</option></select></div>
                    <div class="col-6"><label class="form-label">Berlaku mulai</label><input type="date" name="effective_from" class="form-control" value="{{ now()->startOfMonth()->toDateString() }}" required></div>
                    <div class="col-12"><label class="form-label">Catatan</label><input name="note" class="form-control" maxlength="200"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
            </form></div></div>
        @endforeach
    @endif
@endsection

@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Aturan perhitungan (Spesifikasi Final v1.1)</div>
        <div class="table-responsive"><table class="table mb-0 small align-middle">
            <thead class="table-light"><tr><th>Komponen</th><th>Jenis</th><th>Dasar perhitungan</th><th>Tarif</th></tr></thead>
            <tbody>@foreach ($rules as $r)<tr><td>{{ $r[0] }}</td><td>{{ $r[1] }}</td><td>{{ $r[2] }}</td><td>{{ $r[3] }}</td></tr>@endforeach</tbody>
        </table></div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Tarif transport back-up per lokasi tujuan</div>
        <div class="table-responsive"><table class="table mb-0 small align-middle">
            <thead class="table-light"><tr><th>Lokasi</th><th>Klien</th><th>Tarif per penugasan</th><th>Berlaku mulai</th>@if ($canEdit)<th></th>@endif</tr></thead>
            <tbody>
                @foreach ($locations as $l)
                    <tr>
                        @if ($canEdit)
                            <td>{{ $l->name }}</td><td>{{ $l->client }}</td>
                            <td><input form="t{{ $l->id }}" type="number" name="amount" min="0" step="1" value="{{ $l->amount !== null ? (int) $l->amount : '' }}" class="form-control form-control-sm" style="width:160px" required></td>
                            <td><input form="t{{ $l->id }}" type="date" name="effective_from" value="{{ $l->effective_from ?? now()->startOfMonth()->toDateString() }}" class="form-control form-control-sm" style="width:160px" required></td>
                            <td class="text-end"><button form="t{{ $l->id }}" class="btn btn-sm btn-outline-primary">Simpan</button></td>
                        @else
                            <td>{{ $l->name }}</td><td>{{ $l->client }}</td><td>{{ $l->amount !== null ? \App\Support\Labels::rupiah($l->amount) : 'Belum diatur' }}</td><td>{{ $l->effective_from ? \Carbon\Carbon::parse($l->effective_from)->format('d/m/Y') : '-' }}</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @if ($canEdit)
            @foreach ($locations as $l)<form id="t{{ $l->id }}" method="POST" action="{{ route('aturan-gaji.tarif', $l->id) }}">@csrf</form>@endforeach
        @endif
    </div>
@endsection

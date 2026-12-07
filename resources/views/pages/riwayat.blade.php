@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('riwayat-aktivitas') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md">
                    <label for="searchActivity" class="form-label small fw-semibold">Cari aktivitas</label>
                    <input
                        type="search"
                        name="q"
                        id="searchActivity"
                        value="{{ $search }}"
                        class="form-control"
                        placeholder="Nama pengguna, aktivitas, data, atau alasan..."
                    >
                </div>
                <div class="col-6 col-md-auto d-grid">
                    <button type="submit" class="btn btn-primary">Cari</button>
                </div>
                @if ($search !== '')
                    <div class="col-6 col-md-auto d-grid">
                        <a href="{{ route('riwayat-aktivitas') }}" class="btn btn-outline-secondary">Hapus filter</a>
                    </div>
                @endif
            </form>
            <p class="small text-secondary mb-0 mt-2">Menampilkan aktivitas terbaru. Rincian perubahan ditampilkan dalam istilah yang mudah dibaca, bukan data teknis database.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-nowrap">Waktu</th>
                        <th>Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap">
                                <div class="fw-semibold">{{ $log->created_at?->format('d/m/Y') ?? '—' }}</div>
                                <div class="small text-secondary">{{ $log->created_at?->format('H:i') ?? '' }}</div>
                            </td>
                            <td style="min-width: 150px">
                                <div class="fw-semibold">{{ $log->user?->name ?? 'Sistem / pengguna tidak tersedia' }}</div>
                                @if ($log->user?->email)
                                    <div class="small text-secondary">{{ $log->user->email }}</div>
                                @endif
                            </td>
                            <td style="min-width: 210px">
                                <span class="badge rounded-pill text-bg-primary mb-1">{{ $log->actionLabel() }}</span>
                                <div class="small text-secondary">
                                    {{ $log->entityLabel() }}
                                    @if ($log->entity_id > 0)
                                        <span aria-label="Nomor data">#{{ $log->entity_id }}</span>
                                    @endif
                                </div>
                            </td>
                            <td style="min-width: 280px">
                                @php($changes = $log->changeEntries())
                                @if (count($changes))
                                    <div class="activity-changes">
                                        @foreach ($changes as $change)
                                            <div class="small mb-1">
                                                <span class="fw-semibold">{{ $change['label'] }}:</span>
                                                @if ($change['before'] !== null && $change['after'] !== null)
                                                    <span class="text-secondary">{{ $change['before'] }}</span>
                                                    <span class="mx-1" aria-label="menjadi">→</span>
                                                    <span>{{ $change['after'] }}</span>
                                                @elseif ($change['after'] !== null)
                                                    <span>{{ $change['after'] }}</span>
                                                @else
                                                    <span class="text-secondary">{{ $change['before'] }}</span>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="small text-secondary">Tidak ada rincian perubahan.</span>
                                @endif

                                @if ($log->reason)
                                    <div class="small mt-2 p-2 rounded bg-light">
                                        <span class="fw-semibold">Catatan:</span> {{ $log->reason }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-secondary py-5">
                                <div class="fw-semibold mb-1">Belum ada aktivitas</div>
                                <div class="small">@if ($search !== '') Tidak ditemukan aktivitas yang sesuai dengan pencarian. @else Aktivitas sistem akan muncul di sini setelah ada tindakan pengguna. @endif</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-secondary">Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} aktivitas</span>
                {{ $logs->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection

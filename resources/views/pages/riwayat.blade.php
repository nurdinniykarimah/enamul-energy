@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Data</th><th>Sebelum</th><th>Sesudah</th></tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="text-nowrap">{{ $log->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $log->user?->name ?? '-' }}</td>
                            <td>{{ $log->action }}</td>
                            <td class="text-nowrap">{{ $log->entity }} #{{ $log->entity_id }}</td>
                            <td class="small text-break">{{ $log->before ? json_encode($log->before) : '-' }}</td>
                            <td class="small text-break">{{ $log->after ? json_encode($log->after) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada aktivitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection

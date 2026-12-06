@extends('layouts.app')

@section('title', $page['title'])

@section('content')
    @include('partials.page-header')

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body text-center py-4">
            <div class="text-secondary">Jam server (WIB)</div>
            <div class="display-5 fw-bold" id="jamServer" data-waktu="{{ now()->getTimestampMs() }}">{{ now()->format('H:i:s') }}</div>
            @if ($today)
                <p class="mb-1">Jadwal hari ini: <strong>{{ $today->shift_name }}</strong> ({{ substr($today->start_time, 0, 5) }} - {{ substr($today->end_time, 0, 5) }}) di {{ $today->location }}</p>
                <p class="text-secondary">
                    Check-in: {{ $today->check_in_at ? substr($today->check_in_at, 11, 5) : 'belum' }} |
                    Check-out: {{ $today->check_out_at ? substr($today->check_out_at, 11, 5) : 'belum' }}
                </p>
            @else
                <p class="text-secondary">Tidak ada jadwal hari ini.</p>
            @endif
            <button class="btn btn-primary px-4" disabled>Check-in</button>
            <button class="btn btn-outline-primary px-4" disabled>Check-out</button>
            <p class="small text-secondary mt-3 mb-0">Tombol check-in dan check-out belum aktif.</p>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Riwayat absensi saya</div>
        @include('partials.table', ['columns' => $page['columns'], 'rows' => $rows])
        @if ($paginator && $paginator->hasPages())
            <div class="card-footer bg-white">{{ $paginator->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection

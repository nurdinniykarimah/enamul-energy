@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <div class="d-flex align-items-center mb-3">
        <h1 class="h4 mb-0">Notifikasi</h1>
        <form method="POST" action="{{ route('notifikasi.baca-semua') }}" class="ms-auto">@csrf<button class="btn btn-sm btn-outline-primary">Tandai semua dibaca</button></form>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="list-group list-group-flush">
            @forelse ($items as $n)
                <a href="{{ route('notifikasi.buka', $n->id) }}" class="list-group-item list-group-item-action {{ $n->read_at ? '' : 'fw-semibold' }}">
                    <div class="d-flex justify-content-between"><span>{{ $n->title }}</span><small class="text-secondary">{{ \Carbon\Carbon::parse($n->created_at)->diffForHumans() }}</small></div>
                    @if ($n->body)<div class="small text-secondary fw-normal">{{ $n->body }}</div>@endif
                </a>
            @empty
                <div class="list-group-item text-center text-secondary py-5">Belum ada notifikasi.</div>
            @endforelse
        </div>
        @if ($items->hasPages())<div class="card-footer bg-white">{{ $items->links('pagination::bootstrap-5') }}</div>@endif
    </div>
@endsection

<header class="topbar d-flex align-items-center gap-2 px-3 px-lg-4 py-2 bg-white border-bottom">
    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">Menu</button>

    <span class="text-secondary small d-none d-md-inline">{{ now()->translatedFormat('l, d F Y') }}</span>

    @php
        $notifUnread = \Illuminate\Support\Facades\DB::table('app_notifications')->where('user_id', auth()->id())->whereNull('read_at')->count();
        $notifLatest = \Illuminate\Support\Facades\DB::table('app_notifications')->where('user_id', auth()->id())->orderByDesc('id')->limit(6)->get();
    @endphp
    <div class="ms-auto dropdown">
        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            {!! \App\Support\Icon::svg('bell', 16) !!} Notifikasi @if ($notifUnread > 0)<span class="badge text-bg-danger">{{ $notifUnread > 99 ? '99+' : $notifUnread }}</span>@endif
        </button>
        <div class="dropdown-menu dropdown-menu-end p-0" style="width:340px;max-width:92vw">
            @forelse ($notifLatest as $n)
                <a href="{{ route('notifikasi.buka', $n->id) }}" class="dropdown-item border-bottom py-2 text-wrap {{ $n->read_at ? '' : 'fw-semibold' }}">
                    <div class="small">{{ $n->title }}</div>
                    @if ($n->body)<div class="small text-secondary fw-normal">{{ \Illuminate\Support\Str::limit($n->body, 80) }}</div>@endif
                </a>
            @empty
                <div class="p-3 small text-secondary">Belum ada notifikasi.</div>
            @endforelse
            <a href="{{ route('notifikasi') }}" class="dropdown-item text-center small py-2">Lihat semua</a>
        </div>
    </div>

    <div class="dropdown">
        <button class="btn btn-light btn-sm dropdown-toggle text-start" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            <span class="avatar me-1">{{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->take(2)->map(fn ($w) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($w, 0, 1)))->implode('') }}</span>{{ auth()->user()->name }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()->role->label() }}</span></li>
            <li><a class="dropdown-item" href="{{ route('profil-saya') }}">Profil Saya</a></li>
            <li><a class="dropdown-item" href="{{ route('password.edit') }}">Ganti Password</a></li>
            <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#modalKeluar">Keluar</button></li>
        </ul>
    </div>
</header>

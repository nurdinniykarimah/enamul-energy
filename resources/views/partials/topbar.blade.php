<header class="topbar d-flex align-items-center gap-2 px-3 px-lg-4 py-2 bg-white border-bottom">
    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar">Menu</button>

    <span class="text-secondary small d-none d-md-inline">{{ now()->translatedFormat('l, d F Y') }}</span>

    <div class="ms-auto dropdown">
        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Notifikasi</button>
        <div class="dropdown-menu dropdown-menu-end p-3 small text-secondary">Belum ada notifikasi.</div>
    </div>

    <div class="dropdown">
        <button class="btn btn-light btn-sm dropdown-toggle text-start" type="button" data-bs-toggle="dropdown" aria-expanded="false">
            {{ auth()->user()->name }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><span class="dropdown-item-text small text-secondary">{{ auth()->user()->role->label() }}</span></li>
            <li><a class="dropdown-item" href="{{ route('profil-saya') }}">Profil Saya</a></li>
            <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#modalKeluar">Keluar</button></li>
        </ul>
    </div>
</header>

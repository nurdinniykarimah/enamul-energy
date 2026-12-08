@php
    $menu = collect(config('menu'))
        ->filter(fn ($page, $slug) => ! ($page['hidden'] ?? false) && auth()->user()->accessTo($slug))
        ->groupBy('group', preserveKeys: true);
@endphp

<aside class="offcanvas-lg offcanvas-start sidebar bg-navy text-white" tabindex="-1" id="sidebar">
    <div class="d-flex align-items-center justify-content-between p-3">
        <div class="brand">
            <img src="{{ \App\Support\Img::url('logo-putih') }}" alt="Logo">
            <div>
                <div class="fw-bold lh-sm">Enamul Energy</div>
                <div class="small text-white-50">Management System</div>
            </div>
        </div>
        <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Tutup menu"></button>
    </div>

    <nav class="sidebar-nav px-2 pb-4">
        @foreach ($menu as $group => $pages)
            <div class="sidebar-group">{{ $group }}</div>
            @foreach ($pages as $slug => $page)
                <a href="{{ route($slug) }}" class="sidebar-link {{ request()->routeIs($slug, "$slug.*") ? 'active' : '' }}">{!! \App\Support\Icon::forSlug($slug) !!}<span>{{ $page['title'] }}</span></a>
            @endforeach
        @endforeach
    </nav>
</aside>

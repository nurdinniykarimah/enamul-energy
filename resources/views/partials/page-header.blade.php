<div class="mb-3">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-1">
            <li class="breadcrumb-item">{{ $page['group'] }}</li>
            <li class="breadcrumb-item active" aria-current="page">{{ $page['title'] }}</li>
        </ol>
    </nav>
    <h1 class="h4 mb-0">{{ $page['title'] }}</h1>
    <p class="text-secondary mb-0">{{ $page['desc'] }}</p>
</div>

@isset($page['note'])
    <div class="alert alert-warning py-2 small"><strong>Menunggu konfirmasi:</strong> {{ $page['note'] }}</div>
@endisset

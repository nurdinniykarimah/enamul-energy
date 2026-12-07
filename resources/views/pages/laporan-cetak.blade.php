<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>@media print { .no-print { display: none; } }</style></head>
<body class="bg-white"><div class="container-fluid py-3">
    <div class="no-print mb-2"><button class="btn btn-primary btn-sm" onclick="window.print()">Cetak</button></div>
    <h1 class="h5 mb-0">{{ \App\Support\Setting::get('company_name') }}</h1>
    <div class="mb-3">{{ $title }} - {{ $from->format('d/m/Y') }} s.d. {{ $to->format('d/m/Y') }}</div>
    @include('pages.laporan-tabel')
</div></body></html>

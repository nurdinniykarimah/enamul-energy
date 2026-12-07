<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ \App\Support\Img::url('logo') }}">
    <title>Masuk - {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="row g-0 auth-wrap">
    <div class="col-lg-6 d-none d-lg-block">
        <div class="auth-hero h-100" style="background-image:url('{{ \App\Support\Img::url('hero-login') }}')">
            <div class="hero-text">
                <div class="h2 fw-bold mb-2">PT Enamul Energy Utama</div>
                <p class="mb-0 opacity-75">Absensi, penjadwalan, dan penggajian karyawan dalam satu sistem.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-6 d-flex align-items-center justify-content-center p-4 bg-white">
        <div class="auth-form">
            <img src="{{ \App\Support\Img::url('logo') }}" alt="Logo" class="auth-logo mb-3">

        <h1 class="h4 mb-1">PT Enamul Energy Utama</h1>
        <p class="text-secondary mb-4">Sistem Manajemen Karyawan dan Operasional</p>

        @if (session('success'))
            <div class="alert alert-success" role="alert">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('login.store') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-3">
                <input type="checkbox" class="form-check-input" id="remember" name="remember" value="1">
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <button class="btn btn-primary w-100">Masuk</button>
        </form>

        <p class="text-center small mt-3 mb-0">Belum punya akun? <a href="{{ route('daftar') }}">Daftar</a></p>

        </div>
    </div>
</div>
</body>
</html>

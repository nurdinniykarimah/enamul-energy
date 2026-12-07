<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ \App\Support\Img::url('logo') }}">
    <title>Daftar Akun - {{ config('app.name') }}</title>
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

        <h1 class="h4 mb-1">Daftar Akun</h1>
        <p class="text-secondary mb-4">Akun aktif setelah disetujui Administrasi.</p>

        <form method="POST" action="{{ route('daftar.store') }}" novalidate>
            @csrf
            @foreach ([['name', 'Nama Lengkap', 'text', 'name'], ['email', 'Email', 'email', 'username'], ['kode_karyawan', 'Kode Karyawan (opsional)', 'text', 'off']] as [$f, $label, $type, $ac])
                <div class="mb-3">
                    <label for="{{ $f }}" class="form-label">{{ $label }}</label>
                    <input type="{{ $type }}" id="{{ $f }}" name="{{ $f }}" value="{{ old($f) }}" class="form-control @error($f) is-invalid @enderror" autocomplete="{{ $ac }}">
                    @error($f)<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            @endforeach
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Ulangi Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
            </div>
            <button class="btn btn-primary w-100">Kirim Pendaftaran</button>
        </form>

        <p class="text-center small mt-3 mb-0">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
    
        </div>
    </div>
</div>
</body>
</html>

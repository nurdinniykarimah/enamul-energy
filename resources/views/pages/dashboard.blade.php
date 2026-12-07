@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $role = auth()->user()->role->value;

        $cards = [
            'direktur' => ['Karyawan Aktif', 'Hadir Hari Ini', 'Lokasi Aktif', 'Status Payroll'],
            'komisaris' => ['Karyawan Aktif', 'Klien Aktif', 'Lokasi Aktif', 'Hadir Hari Ini'],
            'admin' => ['Karyawan Aktif', 'Klien Aktif', 'Lokasi Aktif', 'Jadwal Hari Ini'],
            'keuangan' => ['Status Payroll', 'Absensi Terverifikasi', 'Lembur Disetujui', 'Transport Back-up'],
            'supervisor' => ['Hadir Hari Ini', 'Belum Check-in', 'Terlambat', 'Koreksi Menunggu'],
            'leader' => ['Anggota Tim', 'Hadir Hari Ini', 'Belum Check-in', 'Terlambat'],
            'karyawan' => ['Status Hari Ini', 'Jadwal Berikutnya', 'Hadir Bulan Ini', 'Pengajuan Menunggu'],
        ][$role];

        $shortcuts = [
            'direktur' => ['pemantauan-absensi', 'penggajian', 'laporan', 'pengaturan'],
            'komisaris' => ['laporan', 'laporan-gaji'],
            'admin' => ['karyawan', 'penempatan', 'jadwal', 'pengguna', 'pengaturan'],
            'keuangan' => ['penggajian', 'profil-gaji', 'aturan-gaji', 'laporan-gaji'],
            'supervisor' => ['pemantauan-absensi', 'koreksi-absensi', 'izin'],
            'leader' => ['absensi-saya', 'pemantauan-absensi', 'koreksi-absensi'],
            'karyawan' => ['absensi-saya', 'jadwal-saya', 'izin', 'slip-saya'],
        ][$role];
    @endphp

    <div class="hero-banner p-4 mb-3" style="background-image:url('{{ \App\Support\Img::url('banner-dashboard') }}')">
        <div class="small opacity-75">{{ now()->translatedFormat('l, d F Y') }}</div>
        <h1 class="h4 mb-1">Selamat datang, {{ auth()->user()->name }}</h1>
        <div class="opacity-75">Dashboard {{ auth()->user()->role->label() }}</div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($cards as $card)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    @php
                        $ikon = collect(['Karyawan' => 'users', 'Anggota' => 'users', 'Hadir' => 'check', 'Lokasi' => 'pin', 'Klien' => 'building', 'Jadwal' => 'calendar', 'Payroll' => 'wallet', 'Lembur' => 'moon', 'Transport' => 'truck', 'Terlambat' => 'clock', 'Belum' => 'clock', 'Koreksi' => 'edit', 'Pengajuan' => 'file', 'Absensi' => 'eye', 'Status' => 'check'])
                            ->first(fn ($v, $k) => str_contains($card, $k), 'file');
                    @endphp
                    <div class="card-body d-flex align-items-center gap-3">
                        <span class="stat-icon">{!! \App\Support\Icon::svg($ikon, 22) !!}</span>
                        <div class="min-vw-0">
                            <div class="text-secondary small">{{ $card }}</div>
                            <div class="fs-4 fw-bold text-truncate">{{ $values[$card] ?? '-' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">{{ $streakTitle }}</div>
                <div class="card-body">
                    @if (count($streakRows))
                        @include('partials.streak', ['rows' => $streakRows, 'dates' => $streakDates])
                    @else
                        <div class="text-secondary text-center py-4">Belum ada jadwal pada rentang ini.</div>
                    @endif
                    @if (count($myStreak))
                        <hr>
                        <div class="fw-semibold mb-2">Streak kehadiran Anda, 30 hari terakhir</div>
                        @include('partials.streak', ['rows' => $myStreak, 'dates' => $myStreakDates])
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Pintasan</div>
                <div class="list-group list-group-flush">
                    @foreach ($todo as [$text, $n, $slug])
                        <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center list-group-item-warning" href="{{ route($slug) }}">{{ $text }}<span class="badge text-bg-danger">{{ $n }}</span></a>
                    @endforeach
                    @foreach ($shortcuts as $slug)
                        <a class="list-group-item list-group-item-action d-flex align-items-center gap-2" href="{{ route($slug) }}">{!! \App\Support\Icon::forSlug($slug, 16) !!}{{ config("menu.$slug.title") }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

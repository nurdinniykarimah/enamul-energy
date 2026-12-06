@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $role = auth()->user()->role->value;

        $cards = [
            'direktur' => ['Karyawan Aktif', 'Hadir Hari Ini', 'Lokasi Aktif', 'Status Payroll'],
            'admin' => ['Karyawan Aktif', 'Klien Aktif', 'Lokasi Aktif', 'Jadwal Hari Ini'],
            'keuangan' => ['Status Payroll', 'Absensi Terverifikasi', 'Lembur Disetujui', 'Transport Back-up'],
            'supervisor' => ['Hadir Hari Ini', 'Belum Check-in', 'Terlambat', 'Koreksi Menunggu'],
            'leader' => ['Anggota Tim', 'Hadir Hari Ini', 'Belum Check-in', 'Terlambat'],
            'karyawan' => ['Status Hari Ini', 'Jadwal Berikutnya', 'Hadir Bulan Ini', 'Pengajuan Menunggu'],
        ][$role];

        $shortcuts = [
            'direktur' => ['pemantauan-absensi', 'penggajian', 'laporan'],
            'admin' => ['karyawan', 'penempatan', 'jadwal', 'pengguna'],
            'keuangan' => ['penggajian', 'aturan-gaji', 'laporan-gaji'],
            'supervisor' => ['pemantauan-absensi', 'koreksi-absensi', 'izin'],
            'leader' => ['absensi-saya', 'pemantauan-absensi', 'koreksi-absensi'],
            'karyawan' => ['absensi-saya', 'jadwal-saya', 'izin'],
        ][$role];
    @endphp

    <h1 class="h4 mb-0">Selamat datang, {{ auth()->user()->name }}</h1>
    <p class="text-secondary">Dashboard {{ auth()->user()->role->label() }}</p>

    <div class="row g-3 mb-3">
        @foreach ($cards as $card)
            <div class="col-sm-6 col-xl-3">
                <div class="card border-0 shadow-sm stat-card h-100">
                    <div class="card-body">
                        <div class="text-secondary small">{{ $card }}</div>
                        <div class="fs-3 fw-bold">{{ $values[$card] ?? '-' }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">{{ $role === 'keuangan' ? 'Grafik penggajian' : 'Grafik kehadiran' }}</div>
                @if (array_sum($chart) > 0)
                    <div class="card-body">
                        <div class="small text-secondary mb-2">Jumlah hadir, 7 hari terakhir</div>
                        <div class="bar-chart">
                            @foreach ($chart as $day => $total)
                                <div class="bar-item">
                                    <span class="small">{{ $total }}</span>
                                    <div class="bar" style="height: {{ round($total / max($chart) * 180) }}px"></div>
                                    <span class="small text-secondary">{{ $day }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @else
                    <div class="card-body chart-empty d-flex align-items-center justify-content-center text-secondary">
                        Grafik tampil setelah data tersedia.
                    </div>
                @endif
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white fw-semibold">Pintasan</div>
                <div class="list-group list-group-flush">
                    @foreach ($shortcuts as $slug)
                        <a class="list-group-item list-group-item-action" href="{{ route($slug) }}">{{ config("menu.$slug.title") }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endsection

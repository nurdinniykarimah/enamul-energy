<?php

/*
| Sumber tunggal untuk menu, route, halaman, dan hak akses.
| Level akses: kelola, verifikasi, ajukan, lihat. Peran yang tidak ditulis = ditolak (403).
| Dasar: matriks hak akses Rancangan v0.3 bagian 3.1 (masih perlu disetujui mitra).
*/

$semua = ['direktur' => 'lihat', 'komisaris' => 'lihat', 'admin' => 'lihat', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat', 'karyawan' => 'lihat'];
$master = ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat'];
$mandiri = ['leader' => 'ajukan', 'karyawan' => 'ajukan'];
$gaji = ['direktur' => 'verifikasi', 'keuangan' => 'kelola'];

return [
    'dashboard' => [
        'group' => 'Utama', 'title' => 'Dashboard', 'view' => 'pages.dashboard', 'access' => $semua,
        'desc' => 'Ringkasan sesuai peran Anda.',
    ],

    // Menu pribadi
    'profil-saya' => [
        'group' => 'Saya', 'title' => 'Profil Saya', 'view' => 'pages.profil', 'access' => $semua,
        'desc' => 'Data akun dan kepegawaian Anda.',
    ],
    'absensi-saya' => [
        'group' => 'Saya', 'title' => 'Absensi Saya', 'view' => 'pages.absensi', 'access' => $mandiri,
        'desc' => 'Check-in, check-out, dan riwayat kehadiran pribadi.',
        'columns' => ['Tanggal', 'Lokasi', 'Shift', 'Check-in', 'Check-out', 'Terlambat', 'Lokasi GPS', 'Status'],
    ],
    'jadwal-saya' => [
        'group' => 'Saya', 'title' => 'Jadwal Saya', 'access' => $mandiri,
        'desc' => 'Jadwal kerja dan lokasi penempatan Anda.',
        'columns' => ['Tanggal', 'Lokasi', 'Shift', 'Jam Mulai', 'Jam Selesai'],
    ],
    'slip-saya' => [
        'custom' => true, 'group' => 'Saya', 'title' => 'Slip Gaji Saya', 'access' => ['supervisor' => 'lihat', 'leader' => 'lihat', 'karyawan' => 'lihat'],
        'desc' => 'Slip gaji bulanan milik Anda.',
        'columns' => ['Periode', 'Total Pendapatan', 'Total Potongan', 'Gaji Bersih', 'Status'],
    ],

    // Data master
    'karyawan' => [
        'group' => 'Data Master', 'title' => 'Data Karyawan', 'access' => $master, 'custom' => true,
        'desc' => 'Data induk karyawan.',
    ],
    'klien-lokasi' => [
        'group' => 'Data Master', 'title' => 'Klien & Lokasi Penempatan', 'custom' => true,
        'access' => $master + ['karyawan' => 'lihat'],
        'desc' => 'Data klien beserta seluruh lokasi kerja dalam satu tampilan.',
    ],
    // Slug lama dipertahankan untuk proses CRUD dan relasi internal, tetapi tidak lagi ditampilkan sebagai menu terpisah.
    'klien' => [
        'group' => 'Data Master', 'title' => 'Data Klien', 'access' => $master, 'hidden' => true,
        'desc' => 'Organisasi pengguna jasa.',
        'columns' => ['Kode', 'Nama Organisasi', 'Jenis', 'PIC', 'No. Kontak', 'Status'],
    ],
    'lokasi' => [
        'group' => 'Data Master', 'title' => 'Lokasi Penempatan', 'access' => $master + ['karyawan' => 'lihat'], 'hidden' => true,
        'desc' => 'Lokasi kerja milik klien.',
        'columns' => ['Kode', 'Nama Lokasi', 'Klien', 'Alamat', 'PIC Lokasi', 'Koordinat (radius)', 'Status'],
    ],

    // Operasional
    'penempatan' => [
        'group' => 'Operasional', 'title' => 'Penempatan', 'access' => $master,
        'desc' => 'Penugasan karyawan ke lokasi beserta riwayatnya.',
        'columns' => ['Karyawan', 'Klien', 'Lokasi', 'Leader', 'Supervisor', 'Mulai', 'Selesai', 'Status'],
    ],
    'jadwal' => [
        'group' => 'Operasional', 'title' => 'Jadwal Kerja', 'access' => $master,
        'desc' => 'Jadwal dan shift per lokasi.',
        'columns' => ['Tanggal', 'Karyawan', 'Lokasi', 'Shift', 'Jam Mulai', 'Jam Selesai'],
    ],
    'bukti-kerja' => [
        'custom' => true, 'group' => 'Operasional', 'title' => 'Bukti Pengerjaan', 'access' => ['direktur' => 'lihat', 'admin' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'ajukan', 'karyawan' => 'ajukan'],
        'desc' => 'Foto bukti pengerjaan yang diunggah setiap jam selama shift berjalan.',
    ],
    'pemantauan-absensi' => [
        'group' => 'Operasional', 'title' => 'Pemantauan Absensi',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Pantau kehadiran per lokasi dan tanggal.',
        'columns' => ['Tanggal', 'Nama', 'Lokasi', 'Shift', 'Check-in', 'Check-out', 'Terlambat', 'Lokasi GPS', 'Verifikasi'],
    ],
    'koreksi-absensi' => [
        'group' => 'Operasional', 'title' => 'Koreksi Absensi',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'ajukan'],
        'desc' => 'Pengajuan dan pemeriksaan koreksi absensi.',
        'columns' => ['Tanggal', 'Pengaju', 'Check-in Diajukan', 'Check-out Diajukan', 'Alasan', 'Status'],
    ],
    'izin' => [
        'group' => 'Operasional', 'title' => 'Izin & Ketidakhadiran',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'ajukan'],
        'desc' => 'Pengajuan izin, sakit, dan catatan ketidakhadiran.',
        'columns' => ['Karyawan', 'Tanggal Mulai', 'Tanggal Selesai', 'Kategori', 'Pengganti', 'Status'],
    ],
    'pengganti' => [
        'group' => 'Operasional', 'title' => 'Pengganti Karyawan',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Karyawan pengganti saat izin atau tidak hadir.',
        'columns' => ['Tanggal', 'Karyawan Absen', 'Pengganti', 'Lokasi', 'Alasan', 'Verifikasi'],
    ],
    'lembur' => [
        'group' => 'Operasional', 'title' => 'Lembur',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'lihat'],
        'desc' => 'Pekerjaan di luar jam kerja.',
        'columns' => ['Tanggal', 'Karyawan', 'Lokasi', 'Mulai', 'Selesai', 'Durasi', 'Status'],
    ],
    'transport-backup' => [
        'group' => 'Operasional', 'title' => 'Transport Back-up',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'lihat'],
        'desc' => 'Penugasan back-up ke area lain.',
        'columns' => ['Tanggal', 'Karyawan', 'Area Asal', 'Area Tujuan', 'Tarif', 'Status'],
    ],

    // Penggajian
    'penggajian' => [
        'custom' => true, 'group' => 'Penggajian', 'title' => 'Penggajian Bulanan', 'access' => $gaji,
        'desc' => 'Periode dan draft gaji bulanan.',
        'columns' => ['Periode', 'Karyawan', 'Gaji Bulanan', 'Transport', 'Lembur', 'Pot. Absen', 'Pot. Izin', 'Pot. Terlambat', 'Gaji Bersih', 'Status'],
    ],
    'profil-gaji' => [
        'custom' => true, 'group' => 'Penggajian', 'title' => 'Profil Gaji Karyawan', 'access' => $gaji,
        'desc' => 'Gaji pokok dan tunjangan tetap per karyawan, diisi Keuangan.',
    ],
    'aturan-gaji' => [
        'custom' => true, 'group' => 'Penggajian', 'title' => 'Komponen & Aturan Gaji', 'access' => $gaji,
        'desc' => 'Parameter perhitungan yang disahkan perusahaan.',
        'columns' => ['Komponen', 'Jenis', 'Dasar Perhitungan', 'Tarif', 'Berlaku Mulai', 'Status'],
        'rows' => [
            ['Gaji Pokok & Tunjangan', 'Pendapatan', 'Profil gaji per karyawan', 'Diisi Keuangan', '-', 'Belum dihitung sistem'],
            ['Tunjangan Transport Back-up', 'Pendapatan', 'Per penugasan yang disetujui dan dihadiri', 'Per lokasi, diisi Keuangan', '-', 'Belum dihitung sistem'],
            ['Lembur Hari Kerja', 'Pendapatan', 'Upah sejam = (pokok + tunjangan tetap) / 173', 'Jam ke-1: 1,5x; berikutnya: 2x', '-', 'Belum dihitung sistem'],
            ['Potongan Absen tanpa Pengganti', 'Potongan', 'Upah harian = upah tetap / 21 (5 hari) atau / 25 (6 hari)', '1,00 x upah harian', '-', 'Belum dihitung sistem'],
            ['Potongan Izin dengan Pengganti', 'Potongan', 'Upah harian', '0,50 x upah harian', '-', 'Belum dihitung sistem'],
            ['Potongan Terlambat / Pulang Awal', 'Potongan', 'Upah tetap / menit kerja terjadwal sebulan', 'x total menit', '-', 'Belum dihitung sistem'],
        ],
    ],

    // Laporan
    'laporan' => [
        'custom' => true, 'group' => 'Laporan', 'title' => 'Laporan Operasional', 'view' => 'pages.laporan',
        'access' => ['direktur' => 'lihat', 'komisaris' => 'lihat', 'admin' => 'lihat', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat'],
        'desc' => 'Rekap operasional berdasarkan periode dan lokasi.',
        'reports' => ['Karyawan', 'Penempatan', 'Absensi', 'Keterlambatan', 'Izin & Ketidakhadiran', 'Lembur & Back-up'],
    ],
    'laporan-gaji' => [
        'custom' => true, 'group' => 'Laporan', 'title' => 'Laporan Penggajian', 'view' => 'pages.laporan',
        'access' => ['direktur' => 'lihat', 'komisaris' => 'lihat', 'keuangan' => 'lihat'],
        'desc' => 'Rekap gaji bulanan.',
        'reports' => ['Rekap Gaji Bulanan', 'Potongan', 'Tunjangan & Lembur'],
    ],

    // Pengaturan
    'pengguna' => [
        'group' => 'Pengaturan', 'title' => 'Pengguna & Hak Akses', 'custom' => true,
        'access' => ['direktur' => 'kelola', 'admin' => 'kelola'],
        'desc' => 'Akun pengguna dan peran.',
    ],
    'pengaturan' => [
        'custom' => true, 'group' => 'Pengaturan', 'title' => 'Pengaturan Sistem', 'view' => 'pages.pengaturan',
        'access' => ['direktur' => 'kelola', 'admin' => 'kelola'],
        'desc' => 'Pengaturan dasar perusahaan.',
    ],
    'riwayat-aktivitas' => [
        'group' => 'Pengaturan', 'title' => 'Riwayat Aktivitas', 'custom' => true,
        'access' => ['direktur' => 'lihat', 'admin' => 'lihat'],
        'desc' => 'Jejak perubahan data penting.',
    ],
];

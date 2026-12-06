<?php

/*
| Sumber tunggal untuk menu, route, halaman, dan hak akses.
| Level akses: kelola, verifikasi, ajukan, lihat. Peran yang tidak ditulis = ditolak (403).
| Dasar: matriks hak akses Rancangan v0.3 bagian 3.1 (masih perlu disetujui mitra).
*/

$semua = ['direktur' => 'lihat', 'admin' => 'lihat', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat', 'karyawan' => 'lihat'];
$master = ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat'];
$mandiri = ['leader' => 'ajukan', 'karyawan' => 'ajukan'];
$gaji = ['direktur' => 'lihat', 'keuangan' => 'kelola'];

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
        'columns' => ['Tanggal', 'Lokasi', 'Shift', 'Check-in', 'Check-out', 'Terlambat', 'Status'],
    ],
    'jadwal-saya' => [
        'group' => 'Saya', 'title' => 'Jadwal Saya', 'access' => $mandiri,
        'desc' => 'Jadwal kerja dan lokasi penempatan Anda.',
        'columns' => ['Tanggal', 'Lokasi', 'Shift', 'Jam Mulai', 'Jam Selesai'],
    ],
    'slip-saya' => [
        'group' => 'Saya', 'title' => 'Slip Gaji Saya', 'access' => ['karyawan' => 'lihat'],
        'desc' => 'Slip gaji bulanan milik Anda.',
        'columns' => ['Periode', 'Total Pendapatan', 'Total Potongan', 'Gaji Bersih', 'Status'],
        'note' => 'Ketersediaan slip untuk karyawan masih menunggu konfirmasi perusahaan.',
    ],

    // Data master
    'karyawan' => [
        'group' => 'Data Master', 'title' => 'Data Karyawan', 'access' => $master, 'custom' => true,
        'desc' => 'Data induk karyawan.',
    ],
    'klien' => [
        'group' => 'Data Master', 'title' => 'Data Klien', 'access' => $master,
        'desc' => 'Organisasi pengguna jasa.',
        'columns' => ['Kode', 'Nama Organisasi', 'Jenis', 'PIC', 'No. Kontak', 'Status'],
        'fields' => [['Kode Klien', 'text'], ['Nama Organisasi', 'text'], ['Jenis Organisasi', 'text'], ['Alamat', 'textarea'], ['Nama PIC', 'text'], ['No. Kontak', 'tel'], ['Status', 'select', ['Aktif', 'Nonaktif']]],
    ],
    'lokasi' => [
        'group' => 'Data Master', 'title' => 'Lokasi Penempatan', 'access' => $master,
        'desc' => 'Lokasi kerja milik klien.',
        'columns' => ['Kode', 'Nama Lokasi', 'Klien', 'Alamat', 'PIC Lokasi', 'Status'],
        'fields' => [['Kode Lokasi', 'text'], ['Nama Lokasi', 'text'], ['Klien', 'select', []], ['Alamat', 'textarea'], ['PIC Lokasi', 'text'], ['Status', 'select', ['Aktif', 'Nonaktif']]],
    ],

    // Operasional
    'penempatan' => [
        'group' => 'Operasional', 'title' => 'Penempatan', 'access' => $master,
        'desc' => 'Penugasan karyawan ke lokasi beserta riwayatnya.',
        'columns' => ['Karyawan', 'Klien', 'Lokasi', 'Leader', 'Supervisor', 'Mulai', 'Selesai', 'Status'],
        'fields' => [['Karyawan', 'select', []], ['Lokasi', 'select', []], ['Leader', 'select', []], ['Supervisor', 'select', []], ['Tanggal Mulai', 'date'], ['Tanggal Selesai', 'date']],
    ],
    'jadwal' => [
        'group' => 'Operasional', 'title' => 'Jadwal Kerja', 'access' => $master,
        'desc' => 'Jadwal dan shift per lokasi.',
        'columns' => ['Tanggal', 'Karyawan', 'Lokasi', 'Shift', 'Jam Mulai', 'Jam Selesai'],
        'fields' => [['Karyawan', 'select', []], ['Lokasi', 'select', []], ['Tanggal', 'date'], ['Nama Shift', 'text'], ['Jam Mulai', 'time'], ['Jam Selesai', 'time']],
    ],
    'pemantauan-absensi' => [
        'group' => 'Operasional', 'title' => 'Pemantauan Absensi',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Pantau kehadiran per lokasi dan tanggal.',
        'columns' => ['Tanggal', 'Nama', 'Lokasi', 'Shift', 'Check-in', 'Check-out', 'Terlambat', 'Verifikasi'],
    ],
    'koreksi-absensi' => [
        'group' => 'Operasional', 'title' => 'Koreksi Absensi',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'ajukan'],
        'desc' => 'Pengajuan dan pemeriksaan koreksi absensi.',
        'columns' => ['Tanggal', 'Pengaju', 'Check-in Diajukan', 'Check-out Diajukan', 'Alasan', 'Status'],
        'fields' => [['Tanggal Absensi', 'date'], ['Jam Check-in Seharusnya', 'time'], ['Jam Check-out Seharusnya', 'time'], ['Alasan', 'textarea'], ['Bukti Pendukung', 'file']],
        'note' => 'Urutan pemeriksaan Leader lalu Supervisor belum dikonfirmasi.',
    ],
    'izin' => [
        'group' => 'Operasional', 'title' => 'Izin & Ketidakhadiran',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'ajukan', 'karyawan' => 'ajukan'],
        'desc' => 'Pengajuan izin, sakit, dan catatan ketidakhadiran.',
        'columns' => ['Karyawan', 'Tanggal Mulai', 'Tanggal Selesai', 'Kategori', 'Pengganti', 'Status'],
        'fields' => [['Tanggal Mulai', 'date'], ['Tanggal Selesai', 'date'], ['Kategori', 'select', ['Izin', 'Sakit']], ['Alasan', 'textarea'], ['Lampiran', 'file']],
        'note' => 'Kategori izin dan alur persetujuan belum dikonfirmasi.',
    ],
    'pengganti' => [
        'group' => 'Operasional', 'title' => 'Pengganti Karyawan',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Karyawan pengganti saat izin atau tidak hadir.',
        'columns' => ['Tanggal', 'Karyawan Absen', 'Pengganti', 'Lokasi', 'Alasan', 'Verifikasi'],
        'fields' => [['Tanggal', 'date'], ['Karyawan Absen', 'select', []], ['Karyawan Pengganti', 'select', []], ['Lokasi', 'select', []], ['Alasan', 'textarea']],
    ],
    'lembur' => [
        'group' => 'Operasional', 'title' => 'Lembur',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Pekerjaan di luar jam kerja.',
        'columns' => ['Tanggal', 'Karyawan', 'Lokasi', 'Mulai', 'Selesai', 'Durasi', 'Status'],
        'fields' => [['Karyawan', 'select', []], ['Lokasi', 'select', []], ['Tanggal', 'date'], ['Jam Mulai', 'time'], ['Jam Selesai', 'time'], ['Alasan', 'textarea']],
        'note' => 'Tarif, pembulatan durasi, serta pihak pengaju dan penyetuju lembur belum dikonfirmasi.',
    ],
    'transport-backup' => [
        'group' => 'Operasional', 'title' => 'Transport Back-up',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola', 'keuangan' => 'lihat', 'supervisor' => 'verifikasi', 'leader' => 'lihat'],
        'desc' => 'Penugasan back-up ke area lain.',
        'columns' => ['Tanggal', 'Karyawan', 'Area Asal', 'Area Tujuan', 'Bukti', 'Status'],
        'fields' => [['Karyawan', 'select', []], ['Tanggal', 'date'], ['Area Asal', 'select', []], ['Area Tujuan', 'select', []], ['Bukti Penugasan', 'file']],
        'note' => 'Nominal dan kriteria tunjangan transportasi belum dikonfirmasi.',
    ],

    // Penggajian
    'penggajian' => [
        'group' => 'Penggajian', 'title' => 'Penggajian Bulanan', 'access' => $gaji,
        'desc' => 'Periode dan draft gaji bulanan.',
        'columns' => ['Periode', 'Karyawan', 'Gaji Bulanan', 'Transport', 'Lembur', 'Pot. Absen', 'Pot. Izin', 'Pot. Terlambat', 'Gaji Bersih', 'Status'],
        'fields' => [['Tanggal Awal Periode', 'date'], ['Tanggal Akhir Periode', 'date']],
        'note' => 'Perhitungan belum aktif. Formula, cut-off, dan pejabat penyetuju belum dikonfirmasi.',
    ],
    'aturan-gaji' => [
        'group' => 'Penggajian', 'title' => 'Komponen & Aturan Gaji', 'access' => $gaji,
        'desc' => 'Parameter perhitungan yang disahkan perusahaan.',
        'columns' => ['Komponen', 'Jenis', 'Dasar Perhitungan', 'Tarif', 'Berlaku Mulai', 'Status'],
        'rows' => [
            ['Gaji Bulanan', 'Pendapatan'], ['Tunjangan Transport Back-up', 'Pendapatan'], ['Lembur', 'Pendapatan'],
            ['Potongan Absen tanpa Pengganti', 'Potongan'], ['Potongan Izin dengan Pengganti', 'Potongan'], ['Potongan Keterlambatan', 'Potongan'],
        ],
        'note' => 'Semua dasar perhitungan dan tarif menunggu konfirmasi perusahaan.',
    ],

    // Laporan
    'laporan' => [
        'group' => 'Laporan', 'title' => 'Laporan Operasional', 'view' => 'pages.laporan',
        'access' => ['direktur' => 'lihat', 'admin' => 'lihat', 'keuangan' => 'lihat', 'supervisor' => 'lihat', 'leader' => 'lihat'],
        'desc' => 'Rekap operasional berdasarkan periode dan lokasi.',
        'reports' => ['Karyawan', 'Penempatan', 'Absensi', 'Keterlambatan', 'Izin & Ketidakhadiran', 'Lembur & Back-up'],
    ],
    'laporan-gaji' => [
        'group' => 'Laporan', 'title' => 'Laporan Penggajian', 'view' => 'pages.laporan',
        'access' => ['direktur' => 'lihat', 'keuangan' => 'lihat'],
        'desc' => 'Rekap gaji bulanan.',
        'reports' => ['Rekap Gaji Bulanan', 'Potongan', 'Tunjangan & Lembur'],
    ],

    // Pengaturan
    'pengguna' => [
        'group' => 'Pengaturan', 'title' => 'Pengguna & Hak Akses',
        'access' => ['direktur' => 'lihat', 'admin' => 'kelola'],
        'desc' => 'Akun pengguna dan peran.',
        'columns' => ['Nama', 'Email', 'Peran', 'Status'],
        'fields' => [['Nama', 'text'], ['Email', 'email'], ['Peran', 'select', ['Direktur', 'Administrasi', 'Keuangan', 'Supervisor Lapangan', 'Leader Lapangan', 'Karyawan']], ['Password Awal', 'password']],
    ],
    'pengaturan' => [
        'group' => 'Pengaturan', 'title' => 'Pengaturan Sistem', 'view' => 'pages.pengaturan',
        'access' => ['admin' => 'kelola'],
        'desc' => 'Pengaturan dasar perusahaan.',
    ],
    'riwayat-aktivitas' => [
        'group' => 'Pengaturan', 'title' => 'Riwayat Aktivitas', 'custom' => true,
        'access' => ['direktur' => 'lihat', 'admin' => 'lihat'],
        'desc' => 'Jejak perubahan data penting.',
    ],
];

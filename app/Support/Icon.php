<?php

namespace App\Support;

/** Ikon garis sederhana (viewBox 24) untuk menu dan kartu. */
class Icon
{
    private const PATHS = [
        'home' => 'M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10',
        'user' => 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 3.6-7 8-7s8 3 8 7',
        'users' => 'M9 11a3.5 3.5 0 100-7 3.5 3.5 0 000 7zM2 20c0-3.5 3-6 7-6s7 2.5 7 6M17 4a3.5 3.5 0 010 7M22 20c0-2.6-1.6-4.6-4-5.4',
        'clock' => 'M12 21a9 9 0 100-18 9 9 0 000 18zM12 7v5l3 2',
        'calendar' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'file' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'building' => 'M4 21V4h10v17M14 9h6v12M8 8h2M8 12h2M8 16h2M17 13h1M17 17h1M2 21h20',
        'pin' => 'M12 21s7-6.2 7-11a7 7 0 10-14 0c0 4.8 7 11 7 11zM12 12a2.5 2.5 0 100-5 2.5 2.5 0 000 5z',
        'briefcase' => 'M3 8h18v12H3zM9 8V5h6v3M3 13h18',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12zM12 15a3 3 0 100-6 3 3 0 000 6z',
        'edit' => 'M4 20h4L19 9l-4-4L4 16zM14 6l4 4',
        'repeat' => 'M17 2l4 4-4 4M3 11V9a3 3 0 013-3h15M7 22l-4-4 4-4M21 13v2a3 3 0 01-3 3H3',
        'moon' => 'M20 14.5A8.5 8.5 0 019.5 4 8.5 8.5 0 1020 14.5z',
        'truck' => 'M2 6h11v10H2zM13 9h4l3 3v4h-7M6 19a2 2 0 100-4 2 2 0 000 4zM17 19a2 2 0 100-4 2 2 0 000 4z',
        'wallet' => 'M3 7h16a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2zM3 7l12-3v3M16 14h2',
        'card' => 'M3 5h18v14H3zM3 10h18M7 15h4',
        'sliders' => 'M4 7h10M18 7h2M4 17h2M10 17h10M14 5v4M8 15v4',
        'chart' => 'M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3',
        'shield' => 'M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z',
        'cog' => 'M12 15a3 3 0 100-6 3 3 0 000 6zM19 12a7 7 0 00-.1-1.2l2-1.6-2-3.4-2.4 1a7 7 0 00-2-1.2L14 3h-4l-.5 2.6a7 7 0 00-2 1.2l-2.4-1-2 3.4 2 1.6A7 7 0 005 12c0 .4 0 .8.1 1.2l-2 1.6 2 3.4 2.4-1a7 7 0 002 1.2L10 21h4l.5-2.6a7 7 0 002-1.2l2.4 1 2-3.4-2-1.6c.1-.4.1-.8.1-1.2z',
        'history' => 'M3 12a9 9 0 109-9 9 9 0 00-7 3.4M3 4v4h4M12 7v5l3 2',
        'check' => 'M5 12l5 5L20 7',
        'camera' => 'M4 8h4l2-3h4l2 3h4v12H4zM12 17a3.5 3.5 0 100-7 3.5 3.5 0 000 7z',
        'bell' => 'M6 17V11a6 6 0 1112 0v6l2 2H4zM10 21h4',
    ];

    public const BY_SLUG = [
        'dashboard' => 'home', 'profil-saya' => 'user', 'absensi-saya' => 'clock', 'jadwal-saya' => 'calendar', 'slip-saya' => 'file',
        'karyawan' => 'users', 'klien' => 'building', 'klien-lokasi' => 'building', 'lokasi' => 'pin', 'penempatan' => 'briefcase', 'jadwal' => 'calendar',
        'pemantauan-absensi' => 'eye', 'koreksi-absensi' => 'edit', 'izin' => 'file', 'pengganti' => 'repeat', 'lembur' => 'moon',
        'transport-backup' => 'truck', 'bukti-kerja' => 'camera', 'penggajian' => 'wallet', 'profil-gaji' => 'card', 'aturan-gaji' => 'sliders',
        'laporan' => 'chart', 'laporan-gaji' => 'chart', 'pengguna' => 'shield', 'pengaturan' => 'cog', 'riwayat-aktivitas' => 'history',
    ];

    public static function svg(string $name, int $size = 18, string $class = ''): string
    {
        $d = self::PATHS[$name] ?? self::PATHS['file'];

        return '<svg class="ee-icon '.e($class).'" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    }

    public static function forSlug(string $slug, int $size = 18): string
    {
        return self::svg(self::BY_SLUG[$slug] ?? 'file', $size);
    }
}

<?php

namespace App\Support;

/** Label dan warna badge untuk status di seluruh tampilan. */
class Labels
{
    public const STATUS = [
        'menunggu' => ['Menunggu', 'warning'],
        'menunggu_leader' => ['Menunggu Leader', 'warning'],
        'menunggu_supervisor' => ['Menunggu Supervisor', 'warning'],
        'menunggu_karyawan' => ['Menunggu Karyawan', 'warning'],
        'menunggu_verifikasi' => ['Menunggu Verifikasi', 'warning'],
        'pengecualian' => ['Pengecualian', 'warning'],
        'disetujui' => ['Disetujui', 'success'],
        'terverifikasi' => ['Terverifikasi', 'success'],
        'ditolak' => ['Ditolak', 'danger'],
        'dibatalkan' => ['Dibatalkan', 'secondary'],
        'aktif' => ['Aktif', 'success'],
        'selesai' => ['Selesai', 'secondary'],
        'hadir' => ['Hadir', 'success'],
        'izin' => ['Izin', 'warning'],
        'sakit' => ['Sakit', 'warning'],
        'absen' => ['Tanpa Keterangan', 'danger'],
        'draft' => ['Draft', 'secondary'],
        'calculated' => ['Sudah Dihitung', 'info'],
        'review' => ['Menunggu Direktur', 'warning'],
        'approved' => ['Disetujui Direktur', 'success'],
        'paid' => ['Dibayar', 'success'],
        'locked' => ['Terkunci', 'dark'],
        'reopened' => ['Dibuka Ulang', 'danger'],
    ];

    public const CATEGORIES = [
        'izin_pribadi' => 'Izin pribadi',
        'sakit' => 'Sakit (keterangan dokter)',
        'sakit_haid' => 'Sakit menstruasi (maks. 2 hari)',
        'keluarga' => 'Keperluan keluarga/darurat',
        'cuti_tahunan' => 'Cuti tahunan',
        'cuti_menikah' => 'Menikah (3 hari)',
        'cuti_anak' => 'Menikahkan/mengkhitankan/membaptiskan anak (2 hari)',
        'cuti_lahir' => 'Istri melahirkan atau keguguran (2 hari)',
        'cuti_duka' => 'Keluarga inti meninggal (2 hari)',
        'cuti_duka_serumah' => 'Anggota keluarga serumah meninggal (1 hari)',
        'cuti_melahirkan' => 'Cuti melahirkan',
        'cuti_keguguran' => 'Istirahat keguguran',
    ];

    /** Batas hari untuk kategori berdurasi tetap. */
    public const MAX_DAYS = ['sakit_haid' => 2, 'cuti_menikah' => 3, 'cuti_anak' => 2, 'cuti_lahir' => 2, 'cuti_duka' => 2, 'cuti_duka_serumah' => 1];

    public static function status(?string $key): string
    {
        return $key === null ? '-' : (self::STATUS[$key][0] ?? ucfirst(str_replace('_', ' ', $key)));
    }

    /** Warna badge jika teks sama dengan salah satu label status; selain itu null. */
    public static function badge(string $text): ?string
    {
        static $byLabel;
        $byLabel ??= collect(self::STATUS)->mapWithKeys(fn ($v) => [$v[0] => $v[1]])->all();

        return $byLabel[$text] ?? null;
    }

    public static function category(?string $key): string
    {
        return self::CATEGORIES[$key] ?? ucfirst((string) $key);
    }

    public static function rupiah(float|int|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, 0, ',', '.');
    }
}

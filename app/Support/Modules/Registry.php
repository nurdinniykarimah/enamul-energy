<?php

namespace App\Support\Modules;

class Registry
{
    private const MODULES = [
        'klien' => KlienModule::class,
        'lokasi' => LokasiModule::class,
        'penempatan' => PenempatanModule::class,
        'jadwal' => JadwalModule::class,
        'pemantauan-absensi' => AbsensiModule::class,
        'koreksi-absensi' => KoreksiModule::class,
        'izin' => IzinModule::class,
        'pengganti' => PenggantiModule::class,
        'lembur' => LemburModule::class,
        'transport-backup' => TransportModule::class,
    ];

    private static array $instances = [];

    public static function get(string $slug): ?Module
    {
        $class = self::MODULES[$slug] ?? null;

        return $class ? (self::$instances[$slug] ??= new $class) : null;
    }

    /** Tabel lampiran yang boleh diunduh, dan modul pemiliknya. */
    public static function attachmentTables(): array
    {
        return ['attendance_corrections' => 'koreksi-absensi', 'leave_requests' => 'izin', 'backup_assignments' => 'transport-backup'];
    }
}

<?php

namespace App\Enums;

enum Role: string
{
    case Direktur = 'direktur';
    case Komisaris = 'komisaris';
    case Admin = 'admin';
    case Keuangan = 'keuangan';
    case Supervisor = 'supervisor';
    case Leader = 'leader';
    case Karyawan = 'karyawan';

    public function label(): string
    {
        return match ($this) {
            self::Direktur => 'Direktur',
            self::Komisaris => 'Komisaris',
            self::Admin => 'Administrasi',
            self::Keuangan => 'Keuangan',
            self::Supervisor => 'Supervisor Lapangan',
            self::Leader => 'Leader Lapangan',
            self::Karyawan => 'Karyawan',
        };
    }
}

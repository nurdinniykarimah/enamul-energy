<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class Setting
{
    public const DEFAULTS = [
        'company_name' => 'PT Enamul Energy Utama',
        'checkin_open_minutes' => 120,
        'checkout_close_minutes' => 240,
        'late_tolerance_minutes' => 0,
        'default_radius_m' => 200,
        'max_gps_accuracy_m' => 100,
        'contract_reminder_days' => '30,7',
        'photo_enabled' => '1',
        'photo_interval_minutes' => '60',
    ];

    private static ?array $cache = null;

    public static function get(string $key): mixed
    {
        self::$cache ??= DB::table('settings')->pluck('value', 'key')->all();

        return self::$cache[$key] ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    public static function set(string $key, mixed $value, ?int $userId): void
    {
        DB::table('settings')->upsert([['key' => $key, 'value' => (string) $value, 'updated_by' => $userId, 'updated_at' => now()]], ['key'], ['value', 'updated_by', 'updated_at']);
        self::$cache = null;
    }
}

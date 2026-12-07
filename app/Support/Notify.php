<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Notifikasi dalam aplikasi. */
class Notify
{
    public static function users(iterable $userIds, string $title, ?string $body = null, ?string $url = null): void
    {
        $rows = collect($userIds)->filter()->unique()->map(fn ($id) => [
            'user_id' => $id, 'title' => \Illuminate\Support\Str::limit($title, 110, ''), 'body' => $body ? \Illuminate\Support\Str::limit($body, 290, '...') : null, 'url' => $url, 'created_at' => now(),
        ])->values()->all();

        if ($rows) {
            DB::table('app_notifications')->insert($rows);
        }
    }

    public static function roles(array $roles, string $title, ?string $body = null, ?string $url = null): void
    {
        self::users(DB::table('users')->whereIn('role', $roles)->where('is_active', true)->pluck('id'), $title, $body, $url);
    }

    public static function employee(int $employeeId, string $title, ?string $body = null, ?string $url = null): void
    {
        self::users([DB::table('employees')->where('id', $employeeId)->value('user_id')], $title, $body, $url);
    }

    /** ID akun Leader penanggung jawab karyawan, atau null bila Leader belum punya akun. */
    public static function leaderUser(int $employeeId): ?int
    {
        return DB::table('assignments as a')->join('employees as l', 'l.id', '=', 'a.leader_id')
            ->where('a.employee_id', $employeeId)->where('a.status', 'aktif')->value('l.user_id');
    }

    public static function supervisorUser(int $employeeId): ?int
    {
        return DB::table('assignments as a')->join('employees as s', 's.id', '=', 'a.supervisor_id')
            ->where('a.employee_id', $employeeId)->where('a.status', 'aktif')->value('s.user_id');
    }

    /** Pemberi keputusan: Supervisor penanggung jawab, atau Direktur bila tidak ada. */
    public static function deciders(int $employeeId, string $title, ?string $body = null, ?string $url = null): void
    {
        $supervisor = self::supervisorUser($employeeId);

        $supervisor
            ? self::users([$supervisor], $title, $body, $url)
            : self::roles(['direktur'], $title, $body, $url);
    }
}

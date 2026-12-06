<?php

namespace App\Support;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Batas data per pengguna. null berarti semua data; array kosong berarti tidak ada. */
class Scope
{
    public static function employeeIds(User $user): ?array
    {
        if (in_array($user->role, [Role::Direktur, Role::Admin, Role::Keuangan], true)) {
            return null;
        }

        $self = $user->employee?->id;

        if (! $self) {
            return [];
        }

        $column = match ($user->role) {
            Role::Supervisor => 'supervisor_id',
            Role::Leader => 'leader_id',
            default => null,
        };

        if (! $column) {
            return [$self];
        }

        return DB::table('assignments')->where($column, $self)->where('status', 'aktif')
            ->pluck('employee_id')->push($self)->unique()->values()->all();
    }

    public static function locationIds(User $user): ?array
    {
        $employees = self::employeeIds($user);

        if ($employees === null) {
            return null;
        }

        return DB::table('assignments')->whereIn('employee_id', $employees)->where('status', 'aktif')
            ->pluck('work_location_id')->unique()->values()->all();
    }

    public static function limit($query, string $column, ?array $ids)
    {
        return $ids === null ? $query : $query->whereIn($column, $ids);
    }
}

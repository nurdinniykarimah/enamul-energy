<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Employee extends Model
{
    public const STATUSES = [
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'resigned' => 'Mengundurkan Diri',
        'terminated' => 'Diberhentikan',
    ];

    // ID karyawan dibuat otomatis; status hanya diubah lewat aksi status.
    protected $fillable = ['user_id', 'name', 'phone', 'address', 'position', 'join_date'];

    protected $attributes = ['is_active' => true, 'employment_status' => 'active'];

    protected function casts(): array
    {
        return ['join_date' => 'date', 'status_effective_date' => 'date', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee) {
            $employee->employee_code ??= static::nextCode($employee->join_date->year);
        });
    }

    /** Format EE-YYYY-NNNN. Karyawan tidak pernah dihapus, jadi nomor tidak terpakai ulang. */
    public static function nextCode(int $year): string
    {
        $last = static::where('employee_code', 'like', "EE-$year-%")->lockForUpdate()->max('employee_code');

        return sprintf('EE-%d-%04d', $year, (int) substr((string) $last, -4) + 1);
    }

    /** Menonaktifkan karyawan yang tanggal efektif statusnya sudah tiba. */
    public static function applyDueStatus(): void
    {
        static::where('is_active', true)
            ->where('employment_status', '!=', 'active')
            ->whereDate('status_effective_date', '<=', today()->toDateString())
            ->update(['is_active' => false]);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->employment_status] ?? $this->employment_status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

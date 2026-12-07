<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // role dan is_active sengaja tidak fillable agar tidak bisa diubah lewat form biasa.
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = ['role' => 'karyawan', 'is_active' => true, 'must_change_password' => false];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /** Akun nonaktif, atau masa kerja karyawan yang tertaut sudah berakhir. */
    public function isBlocked(): bool
    {
        if (! $this->is_active) {
            return true;
        }

        $employee = $this->employee()->first();

        return $employee !== null
            && $employee->employment_status !== 'active'
            && $employee->status_effective_date?->lte(today()) === true;
    }

    /** Peran akun yang boleh dikelola. Administrasi hanya akun operasional lapangan. */
    public function manageableRoles(): array
    {
        return match ($this->role) {
            Role::Direktur => Role::cases(),
            Role::Admin => [Role::Supervisor, Role::Leader, Role::Karyawan],
            default => [],
        };
    }

    public function canManageAccount(User $other): bool
    {
        return in_array($other->role, $this->manageableRoles(), true);
    }

    /** No. HP dan alamat karyawan hanya untuk Direktur dan Administrasi. */
    public function canSeeContacts(): bool
    {
        return in_array($this->role, [Role::Direktur, Role::Admin], true);
    }

    /** Level akses ke sebuah halaman: kelola, verifikasi, ajukan, lihat, atau null. */
    public function accessTo(string $page): ?string
    {
        return config("menu.$page.access.{$this->role->value}");
    }
}

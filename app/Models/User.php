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

    protected $attributes = ['role' => 'karyawan', 'is_active' => true];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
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

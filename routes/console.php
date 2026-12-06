<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('akun:demo', function () {
    if (! app()->environment('local')) {
        $this->error('Perintah ini hanya untuk environment local.');

        return 1;
    }

    $password = (string) $this->secret('Buat password untuk semua akun demo (minimal 8 karakter)');

    if (strlen($password) < 8) {
        $this->error('Password terlalu pendek.');

        return 1;
    }

    foreach (Role::cases() as $role) {
        $email = "{$role->value}@example.test";

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $user->name ?: $role->label(),
            'password' => $password,
            'role' => $role,
            'is_active' => true,
        ])->save();

        $this->info("$email  ({$role->label()})");
    }
})->purpose('Membuat akun demo untuk setiap peran (local saja)');

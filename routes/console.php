<?php

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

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
            'approval_status' => 'approved',
        ])->save();

        $this->info("$email  ({$role->label()})");
    }
})->purpose('Membuat akun demo untuk setiap peran (local saja)');


Artisan::command('lokasi:koordinat {lat} {lng} {--radius=200} {--semua : Timpa juga lokasi yang sudah punya koordinat}', function (string $lat, string $lng) {
    if (! is_numeric($lat) || ! is_numeric($lng) || abs((float) $lat) > 90 || abs((float) $lng) > 180) {
        $this->error('Koordinat tidak valid. Contoh: php artisan lokasi:koordinat -6.2088 106.8456');

        return 1;
    }

    $n = DB::table('work_locations')->when(! $this->option('semua'), fn ($q) => $q->whereNull('latitude'))
        ->update(['latitude' => $lat, 'longitude' => $lng, 'radius_m' => (int) $this->option('radius'), 'updated_at' => now()]);

    $this->info("$n lokasi diperbarui. Untuk koordinat yang benar per lokasi, ubah lewat menu Lokasi Penempatan (tombol Gunakan lokasi saya).");
})->purpose('Mengisi koordinat GPS lokasi yang belum punya (berguna saat demo di satu tempat)');

Artisan::command('gaji:contoh {--yes : Konfirmasi}', function () {
    if (! app()->environment('local')) {
        $this->error('Perintah ini hanya untuk environment local.');

        return 1;
    }

    if (! $this->option('yes') && ! $this->confirm('Ini mengisi profil gaji dan tarif transport dengan NILAI CONTOH untuk demo, bukan data resmi perusahaan. Lanjutkan?')) {
        return 1;
    }

    $made = 0;

    foreach (DB::table('employees')->where('is_active', true)->get(['id']) as $e) {
        if (DB::table('salary_profiles')->where('employee_id', $e->id)->exists()) {
            continue;
        }

        DB::table('salary_profiles')->insert([
            'employee_id' => $e->id, 'base_salary' => 3000000, 'fixed_allowance' => 500000, 'variable_allowance' => 0, 'work_pattern' => 6,
            'effective_from' => now()->startOfYear()->toDateString(), 'note' => 'Nilai contoh demo - ganti dengan data resmi', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $made++;
    }

    foreach (DB::table('work_locations')->pluck('id') as $id) {
        DB::table('transport_rates')->insertOrIgnore(['work_location_id' => $id, 'amount' => 50000, 'effective_from' => now()->startOfYear()->toDateString(), 'created_at' => now(), 'updated_at' => now()]);
    }

    $this->info("$made profil gaji contoh dan tarif transport contoh dibuat. Ganti dengan data resmi lewat menu Profil Gaji dan Komponen & Aturan Gaji.");
})->purpose('Mengisi nilai gaji CONTOH untuk demo (local saja, opsional)');


Artisan::command('demo:siapkan-3-bulan {--yes : Lewati konfirmasi interaktif}', function () {
    if (! app()->environment(['local', 'testing'])) {
        $this->error('Perintah ini hanya boleh dijalankan pada environment local/testing.');

        return 1;
    }

    $from = today()->subMonthsNoOverflow(3)->toDateString();
    $to = today()->toDateString();

    if (! $this->option('yes') && ! $this->confirm("Perintah ini akan mengisi data SIMULASI untuk periode {$from} sampai {$to} dan memperbarui seluruh alamat ke Sumatera Utara. Lanjutkan?")) {
        $this->warn('Tidak ada perubahan data.');

        return 1;
    }

    $exitCode = $this->call('db:seed', [
        '--class' => \Database\Seeders\DemoOperasionalTigaBulanSeeder::class,
        '--force' => true,
    ]);

    if ($exitCode !== 0) {
        $this->error('Pembuatan data demo gagal. Periksa pesan error di atas; transaksi seeder akan dibatalkan.');
    }

    return $exitCode;
})->purpose('Membuat data demo operasional tiga bulan di Sumatera Utara (local/testing saja)');

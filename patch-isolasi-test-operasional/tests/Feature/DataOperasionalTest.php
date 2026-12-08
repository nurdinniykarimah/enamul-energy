<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;
use Database\Seeders\OperasionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Never let this feature suite run against the company's MariaDB data.
        $this->assertSame(
            'sqlite',
            DB::connection()->getDriverName(),
            'Test operasional wajib memakai SQLite terisolasi. Periksa phpunit.xml dan jalankan php artisan optimize:clear.'
        );

        $this->withoutVite();
        $this->travelTo(now()->setTime(9, 0));
        $this->seed(OperasionalSeeder::class);

        // Fail here (with an actionable message) if the seeder returned early.
        $this->assertDatabaseHas('users', ['role' => Role::Direktur->value]);
        $this->assertDatabaseHas('users', ['role' => Role::Karyawan->value]);
        $this->assertDatabaseHas('clients', ['code' => 'KL-001']);
    }

    private function akun(string $peran): User
    {
        $role = Role::tryFrom($peran);
        $this->assertNotNull($role, "Role test '$peran' tidak dikenal.");

        $user = User::query()->where('role', $role->value)->orderBy('id')->first();
        $this->assertNotNull(
            $user,
            "Akun role '$peran' tidak ditemukan. Pastikan OperasionalSeeder berhasil dijalankan pada database SQLite yang bersih."
        );

        return $user;
    }

    public function test_semua_halaman_terbuka_dengan_data(): void
    {
        foreach (['direktur', 'admin', 'keuangan', 'supervisor', 'leader', 'karyawan'] as $peran) {
            foreach (config('menu') as $slug => $page) {
                if (! isset($page['access'][$peran])) {
                    continue;
                }

                $status = $this->actingAs($this->akun($peran))->get("/$slug?q=a&tanggal=".today()->toDateString())->getStatusCode();
                $this->assertSame(200, $status, "$peran membuka /$slug");

                $status = $this->get("/$slug")->getStatusCode();
                $this->assertSame(200, $status, "$peran membuka /$slug tanpa filter");
            }
        }
    }

    public function test_karyawan_hanya_melihat_data_sendiri(): void
    {
        $this->actingAs($this->akun('karyawan'))->get('/izin')->assertOk()->assertDontSee('Dimas Saputra');
        $this->get('/koreksi-absensi')->assertOk()->assertDontSee('Citra Ayu Wulandari');
    }

    public function test_leader_hanya_melihat_timnya(): void
    {
        $this->actingAs($this->akun('leader'));
        $anggota = Employee::where('name', 'Budi Santoso')->sole();
        $bukanAnggota = Employee::where('name', 'Citra Ayu Wulandari')->sole();

        $this->get("/karyawan/{$anggota->id}")->assertOk();
        $this->get("/karyawan/{$bukanAnggota->id}")->assertForbidden();
        $this->get('/pemantauan-absensi?q=Citra')->assertOk()->assertSee('Belum ada data.');
    }

    public function test_seeder_tidak_menggandakan_data(): void
    {
        $jumlah = Employee::count();
        $this->seed(OperasionalSeeder::class);

        $this->assertSame($jumlah, Employee::count());
    }
}

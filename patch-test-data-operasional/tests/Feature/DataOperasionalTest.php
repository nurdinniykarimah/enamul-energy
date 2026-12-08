<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Database\Seeders\OperasionalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->travelTo(now()->setTime(9, 0));
        $this->seed(OperasionalSeeder::class);
    }

    private function akun(string $peran): User
    {
        return User::query()->where('role', $peran)->orderBy('id')->firstOrFail();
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

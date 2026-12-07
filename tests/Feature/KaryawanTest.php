<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KaryawanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function pengguna(Role $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    private function data(array $ubah = []): array
    {
        return array_merge([
            'name' => 'Karyawan Contoh',
            'phone' => '0800000000',
            'address' => 'Alamat contoh',
            'position' => 'Cleaning Service',
            'join_date' => '2026-01-05',
        ], $ubah);
    }

    private function dataStatus(string $status, string $tanggal): array
    {
        return ['employment_status' => $status, 'status_effective_date' => $tanggal, 'reason' => 'Alasan uji'];
    }

    public function test_id_otomatis_dan_berurutan(): void
    {
        $this->actingAs($this->pengguna(Role::Admin));
        $this->post('/karyawan', $this->data(['employee_code' => 'BEBAS']))->assertSessionHasNoErrors();
        $this->post('/karyawan', $this->data(['name' => 'Kedua']))->assertSessionHasNoErrors();

        $this->assertSame(['EE-2026-0001', 'EE-2026-0002'], Employee::orderBy('id')->pluck('employee_code')->all());
    }

    public function test_admin_bisa_mengubah_data_dan_status(): void
    {
        $employee = Employee::create($this->data());
        $this->actingAs($this->pengguna(Role::Admin));

        $this->get('/karyawan/tambah')->assertOk();
        $this->get("/karyawan/{$employee->id}")->assertOk();
        $this->get("/karyawan/{$employee->id}/ubah")->assertOk();
        $this->put("/karyawan/{$employee->id}", $this->data(['position' => 'Leader']))->assertSessionHasNoErrors();
        $this->assertSame('Leader', $employee->fresh()->position);

        $this->patch("/karyawan/{$employee->id}/status", $this->dataStatus('resigned', today()->toDateString()))->assertSessionHasNoErrors();
        $this->assertFalse($employee->fresh()->is_active);
        $this->get('/riwayat-aktivitas')->assertOk()->assertSee('Alasan uji');
    }

    public function test_akun_diblokir_mulai_tanggal_efektif(): void
    {
        $akun = $this->pengguna(Role::Karyawan);
        $employee = Employee::create($this->data(['user_id' => $akun->id]));
        $this->actingAs($this->pengguna(Role::Admin))
            ->patch("/karyawan/{$employee->id}/status", $this->dataStatus('resigned', today()->addDays(3)->toDateString()));

        $this->assertFalse($akun->fresh()->isBlocked());
        $this->travel(4)->days();
        $this->assertTrue($akun->fresh()->isBlocked());

        auth()->logout();
        $this->post('/login', ['email' => $akun->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_selain_admin_tidak_bisa_mengubah_data(): void
    {
        $employee = Employee::create($this->data());

        foreach ([Role::Direktur, Role::Komisaris, Role::Keuangan, Role::Supervisor, Role::Leader, Role::Karyawan] as $role) {
            $this->actingAs($this->pengguna($role));

            $this->post('/karyawan', $this->data())->assertForbidden();
            $this->put("/karyawan/{$employee->id}", $this->data())->assertForbidden();
            $this->patch("/karyawan/{$employee->id}/status", $this->dataStatus('inactive', today()->toDateString()))->assertForbidden();
        }

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_kontak_disembunyikan_dari_keuangan(): void
    {
        $employee = Employee::create($this->data());

        $this->actingAs($this->pengguna(Role::Keuangan))
            ->get("/karyawan/{$employee->id}")
            ->assertOk()
            ->assertDontSee('0800000000')
            ->assertDontSee('Alamat contoh');
    }

    public function test_pencarian_dan_filter_status(): void
    {
        Employee::create($this->data());
        Employee::create($this->data(['name' => 'Orang Lain']));

        $this->actingAs($this->pengguna(Role::Admin))
            ->get('/karyawan?q=Contoh&status=aktif')
            ->assertSee('Karyawan Contoh')
            ->assertDontSee('Orang Lain');
    }
}

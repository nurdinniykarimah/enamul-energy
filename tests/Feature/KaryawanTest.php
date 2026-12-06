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
            'employee_code' => 'DUMMY-001',
            'name' => 'Karyawan Contoh',
            'phone' => '0800000000',
            'address' => 'Alamat contoh',
            'position' => 'Cleaning Service',
            'join_date' => '2026-01-05',
        ], $ubah);
    }

    public function test_admin_bisa_menambah_mengubah_dan_menonaktifkan(): void
    {
        $this->actingAs($this->pengguna(Role::Admin));

        $this->get('/karyawan/tambah')->assertOk();
        $this->post('/karyawan', $this->data())->assertSessionHasNoErrors()->assertRedirect();
        $employee = Employee::sole();
        $this->get("/karyawan/{$employee->id}")->assertOk()->assertSee('Karyawan Contoh');
        $this->get("/karyawan/{$employee->id}/ubah")->assertOk();

        $this->put("/karyawan/{$employee->id}", $this->data(['position' => 'Leader']))->assertSessionHasNoErrors();
        $this->assertSame('Leader', $employee->fresh()->position);

        $this->patch("/karyawan/{$employee->id}/status")->assertRedirect();
        $this->assertFalse($employee->fresh()->is_active);

        $this->assertDatabaseCount('audit_logs', 3);
        $this->get('/riwayat-aktivitas')->assertOk()->assertSee('Ubah status karyawan');
    }

    public function test_id_karyawan_tidak_boleh_ganda(): void
    {
        Employee::create($this->data());

        $this->actingAs($this->pengguna(Role::Admin))
            ->post('/karyawan', $this->data())
            ->assertSessionHasErrors('employee_code');

        $this->assertDatabaseCount('employees', 1);
    }

    public function test_selain_admin_tidak_bisa_mengubah_data(): void
    {
        $employee = Employee::create($this->data());

        foreach ([Role::Direktur, Role::Keuangan, Role::Supervisor, Role::Leader, Role::Karyawan] as $role) {
            $this->actingAs($this->pengguna($role));

            $this->get('/karyawan/tambah')->assertForbidden();
            $this->post('/karyawan', $this->data(['employee_code' => 'X']))->assertForbidden();
            $this->put("/karyawan/{$employee->id}", $this->data())->assertForbidden();
            $this->patch("/karyawan/{$employee->id}/status")->assertForbidden();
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
        Employee::create($this->data(['employee_code' => 'DUMMY-002', 'name' => 'Orang Lain']));

        $this->actingAs($this->pengguna(Role::Admin))
            ->get('/karyawan?q=Contoh&status=aktif')
            ->assertSee('Karyawan Contoh')
            ->assertDontSee('Orang Lain');
    }
}

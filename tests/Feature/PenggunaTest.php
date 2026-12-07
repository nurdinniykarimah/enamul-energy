<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PenggunaTest extends TestCase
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

    private function akunBaru(string $role): array
    {
        return ['name' => 'Akun Uji', 'email' => 'uji@example.test', 'role' => $role, 'password' => 'rahasia123'];
    }

    public function test_admin_membuat_akun_dan_pengguna_wajib_ganti_password(): void
    {
        $this->actingAs($this->pengguna(Role::Admin));
        $this->get('/pengguna')->assertOk();
        $this->get('/pengguna/tambah')->assertOk();
        $this->post('/pengguna', $this->akunBaru('karyawan'))->assertSessionHasNoErrors();

        $akun = User::where('email', 'uji@example.test')->sole();
        $this->assertTrue($akun->must_change_password);
        $this->get("/pengguna/{$akun->id}/ubah")->assertOk();

        $this->actingAs($akun)->get('/dashboard')->assertRedirect('/ganti-password');
        $this->get('/ganti-password')->assertOk();
        $this->put('/ganti-password', [
            'current_password' => 'rahasia123', 'password' => 'passwordbaru1', 'password_confirmation' => 'passwordbaru1',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard');

        $this->assertFalse($akun->fresh()->must_change_password);
        $this->assertTrue(Hash::check('passwordbaru1', $akun->fresh()->password));
    }

    public function test_admin_tidak_bisa_membuat_atau_mengelola_akun_direktur(): void
    {
        $direktur = $this->pengguna(Role::Direktur);
        $this->actingAs($this->pengguna(Role::Admin));

        $this->post('/pengguna', $this->akunBaru('direktur'))->assertSessionHasErrors('role');
        $this->get("/pengguna/{$direktur->id}/ubah")->assertForbidden();
        $this->patch("/pengguna/{$direktur->id}/status")->assertForbidden();
        $this->put("/pengguna/{$direktur->id}/password", ['password' => 'rahasia123'])->assertForbidden();
        $this->assertTrue($direktur->fresh()->is_active);
    }

    public function test_direktur_bisa_menonaktifkan_akun_tetapi_bukan_miliknya(): void
    {
        $direktur = $this->pengguna(Role::Direktur);
        $admin = $this->pengguna(Role::Admin);
        $this->actingAs($direktur);

        $this->patch("/pengguna/{$direktur->id}/status")->assertForbidden();
        $this->patch("/pengguna/{$admin->id}/status")->assertRedirect();
        $this->assertFalse($admin->fresh()->is_active);
    }

    public function test_komisaris_hanya_baca_ringkasan(): void
    {
        $this->actingAs($this->pengguna(Role::Komisaris));

        $this->get('/dashboard')->assertOk();
        $this->get('/laporan')->assertOk();
        $this->get('/karyawan')->assertForbidden();
        $this->get('/pengguna')->assertForbidden();
        $this->get('/penggajian')->assertForbidden();
    }
}

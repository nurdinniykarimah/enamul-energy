<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PendaftaranTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function daftar(string $email = 'baru@example.test'): void
    {
        $this->post(route('daftar.store'), [
            'name' => 'Calon Pengguna', 'email' => $email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('login'));
    }

    public function test_pendaftaran_membuat_akun_menunggu_persetujuan(): void
    {
        $this->daftar();

        $user = User::where('email', 'baru@example.test')->firstOrFail();
        $this->assertSame('pending', $user->approval_status);
        $this->assertFalse((bool) $user->is_active);
        $this->assertSame(Role::Karyawan, $user->role);
    }

    public function test_akun_pending_tidak_dapat_masuk(): void
    {
        $this->daftar();

        $this->post(route('login.store'), ['email' => 'baru@example.test', 'password' => 'rahasia123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_menyetujui_lalu_akun_dapat_masuk(): void
    {
        $this->daftar();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => Role::Admin])->save();
        $calon = User::where('email', 'baru@example.test')->firstOrFail();

        $this->actingAs($admin)->post(route('pengguna.setujui', $calon), ['role' => 'karyawan'])->assertRedirect(route('pengguna'));
        $this->post(route('logout'));

        $calon->refresh();
        $this->assertSame('approved', $calon->approval_status);
        $this->assertTrue((bool) $calon->is_active);
    }

    public function test_karyawan_tidak_dapat_menyetujui_pendaftaran(): void
    {
        $this->daftar();
        $biasa = User::factory()->create();
        $biasa->forceFill(['role' => Role::Karyawan])->save();
        $calon = User::where('email', 'baru@example.test')->firstOrFail();

        $this->actingAs($biasa)->post(route('pengguna.setujui', $calon), ['role' => 'karyawan'])->assertForbidden();
    }
}

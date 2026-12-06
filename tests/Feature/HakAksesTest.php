<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HakAksesTest extends TestCase
{
    use RefreshDatabase;

    private function pengguna(Role $role, bool $aktif = true): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => $aktif])->save();

        return $user;
    }

    public function test_setiap_halaman_sesuai_hak_akses_setiap_peran(): void
    {
        $this->withoutVite();

        foreach (Role::cases() as $role) {
            $user = $this->pengguna($role);

            foreach (config('menu') as $slug => $page) {
                $status = isset($page['access'][$role->value]) ? 200 : 403;
                $actual = $this->actingAs($user)->get("/$slug")->getStatusCode();

                $this->assertSame($status, $actual, "{$role->value} membuka /$slug");
            }
        }
    }

    public function test_karyawan_tidak_bisa_membuka_penggajian(): void
    {
        $this->actingAs($this->pengguna(Role::Karyawan))->get('/penggajian')->assertForbidden();
    }

    public function test_akun_nonaktif_ditolak(): void
    {
        $this->actingAs($this->pengguna(Role::Admin, false))->get('/dashboard')->assertForbidden();
    }
}

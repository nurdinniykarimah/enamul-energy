<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatAktivitasTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_riwayat_menampilkan_perubahan_dengan_label_yang_mudah_dibaca(): void
    {
        $admin = User::factory()->create(['name' => 'Sintia']);
        $admin->forceFill(['role' => Role::Admin])->save();

        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Ubah status akun',
            'entity' => 'users',
            'entity_id' => 12,
            'before' => ['is_active' => true],
            'after' => ['is_active' => false],
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/riwayat-aktivitas')
            ->assertOk()
            ->assertSee('Sintia')
            ->assertSee('Akun pengguna')
            ->assertSee('Status akun')
            ->assertSee('Aktif')
            ->assertSee('Nonaktif')
            ->assertDontSee('&quot;is_active&quot;');
    }

    public function test_riwayat_dapat_difilter_dengan_nama_pengguna(): void
    {
        $admin = User::factory()->create(['name' => 'Sintia']);
        $admin->forceFill(['role' => Role::Admin])->save();
        AuditLog::create([
            'user_id' => $admin->id,
            'action' => 'Login',
            'entity' => 'users',
            'entity_id' => $admin->id,
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/riwayat-aktivitas?q=Sintia')
            ->assertOk()
            ->assertSee('Masuk ke sistem');
    }
}

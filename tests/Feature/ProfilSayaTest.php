<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfilSayaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_nama_kepegawaian_di_profil_mengikuti_nama_akun_pengguna(): void
    {
        $user = User::factory()->create(['name' => 'Nama dari Akun']);
        Employee::create([
            'user_id' => $user->id,
            'name' => 'Nama Lama pada Master Karyawan',
            'phone' => '0800000000',
            'address' => 'Alamat contoh',
            'position' => 'Staf Operasional',
            'join_date' => '2026-01-05',
        ]);

        $this->actingAs($user)
            ->get('/profil-saya')
            ->assertOk()
            ->assertSee('Nama dari Akun')
            ->assertDontSee('Nama Lama pada Master Karyawan');
    }
}

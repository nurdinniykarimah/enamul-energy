<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Support\Scope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KlienLokasiTerpaduTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_admin_dapat_melihat_klien_dan_lokasi_dalam_satu_halaman(): void
    {
        $admin = User::factory()->create(['name' => 'Sintia']);
        $admin->forceFill(['role' => Role::Admin])->save();

        $clientId = DB::table('clients')->insertGetId([
            'code' => 'CL-TEST',
            'name' => 'PT Klien Contoh',
            'type' => 'Perkantoran',
            'contact_name' => 'PIC Contoh',
            'contact_phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('work_locations')->insert([
            'client_id' => $clientId,
            'code' => 'LOC-TEST',
            'name' => 'Gedung Contoh',
            'address' => 'Jl. Lokasi No. 2',
            'contact_name' => 'PIC Lokasi',
            'latitude' => -6.2,
            'longitude' => 106.8,
            'radius_m' => 200,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/klien-lokasi')
            ->assertOk()
            ->assertSee('Klien & Lokasi Penempatan')
            ->assertSee('PT Klien Contoh')
            ->assertSee('Gedung Contoh')
            ->assertSee('CL-TEST')
            ->assertSee('LOC-TEST');
    }
    public function test_daftar_lokasi_menampilkan_leader_dan_supervisor_penanggung_jawab(): void
    {
        $admin = User::factory()->create(['name' => 'Sintia']);
        $admin->forceFill(['role' => Role::Admin])->save();

        $clientId = DB::table('clients')->insertGetId([
            'code' => 'CL-MGR',
            'name' => 'PT Penempatan Contoh',
            'type' => 'Perkantoran',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locationId = DB::table('work_locations')->insertGetId([
            'client_id' => $clientId,
            'code' => 'LK-MGR',
            'name' => 'Lokasi dengan Penanggung Jawab',
            'address' => 'Jl. Pengujian No. 10',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $leaderId = DB::table('employees')->insertGetId([
            'employee_code' => 'EE-2026-9101',
            'name' => 'Leader Uji Lokasi',
            'position' => 'Leader Lapangan',
            'join_date' => today()->toDateString(),
            'is_active' => true,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supervisorId = DB::table('employees')->insertGetId([
            'employee_code' => 'EE-2026-9102',
            'name' => 'Supervisor Uji Lokasi',
            'position' => 'Supervisor Lapangan',
            'join_date' => today()->toDateString(),
            'is_active' => true,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('assignments')->insert([
            'employee_id' => $leaderId,
            'work_location_id' => $locationId,
            'leader_id' => $leaderId,
            'supervisor_id' => $supervisorId,
            'start_date' => today()->toDateString(),
            'status' => 'aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/klien-lokasi')
            ->assertOk()
            ->assertSee('Leader Uji Lokasi')
            ->assertSee('Supervisor Uji Lokasi');
    }
    public function test_scope_supervisor_mencakup_tiga_lokasi_yang_ditugaskan(): void
    {
        $supervisor = User::factory()->create(['name' => 'Supervisor Tiga Lokasi']);
        $supervisor->forceFill(['role' => Role::Supervisor])->save();

        $clientId = DB::table('clients')->insertGetId([
            'code' => 'CL-SPV',
            'name' => 'Klien Cakupan Supervisor',
            'type' => 'Perkantoran',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $supervisorEmployeeId = DB::table('employees')->insertGetId([
            'user_id' => $supervisor->id,
            'employee_code' => 'EE-2026-9200',
            'name' => 'Supervisor Tiga Lokasi',
            'position' => 'Supervisor Lapangan',
            'join_date' => today()->toDateString(),
            'is_active' => true,
            'employment_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locationIds = [];
        foreach (range(1, 3) as $number) {
            $locationId = DB::table('work_locations')->insertGetId([
                'client_id' => $clientId,
                'code' => sprintf('LK-SPV-%02d', $number),
                'name' => sprintf('Lokasi Supervisor %02d', $number),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $locationIds[] = $locationId;

            $leaderId = DB::table('employees')->insertGetId([
                'employee_code' => sprintf('EE-2026-92%02d', $number),
                'name' => sprintf('Leader Supervisor %02d', $number),
                'position' => 'Leader Lapangan',
                'join_date' => today()->toDateString(),
                'is_active' => true,
                'employment_status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('assignments')->insert([
                'employee_id' => $leaderId,
                'work_location_id' => $locationId,
                'leader_id' => $leaderId,
                'supervisor_id' => $supervisorEmployeeId,
                'start_date' => today()->toDateString(),
                'status' => 'aktif',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->assertEqualsCanonicalizing($locationIds, Scope::locationIds($supervisor));
    }


}

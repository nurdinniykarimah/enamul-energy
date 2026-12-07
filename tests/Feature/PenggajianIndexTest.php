<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PenggajianIndexTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_daftar_periode_gaji_dapat_dibuka_dengan_mode_group_by_ketat(): void
    {
        $finance = User::factory()->create();
        $finance->forceFill(['role' => Role::Keuangan])->save();
        $employee = Employee::create([
            'name' => 'Karyawan Uji',
            'position' => 'Cleaning Service',
            'join_date' => '2026-01-01',
        ]);
        $periodId = DB::table('payroll_periods')->insertGetId([
            'year' => 2026,
            'month' => 12,
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('payroll_items')->insert([
            'payroll_period_id' => $periodId,
            'employee_id' => $employee->id,
            'net' => 1250000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($finance)
            ->get('/penggajian')
            ->assertOk()
            ->assertSee('Desember 2026')
            ->assertSee('Rp 1.250.000');
    }
}

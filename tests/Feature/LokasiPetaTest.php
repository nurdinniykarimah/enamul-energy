<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class LokasiPetaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['name' => 'Admin Peta']);
        $admin->forceFill(['role' => Role::Admin])->save();

        return $admin;
    }

    public function test_form_tambah_lokasi_menyediakan_peta_interaktif_dan_gps(): void
    {
        $this->actingAs($this->admin())
            ->get(route('form.create', 'lokasi'))
            ->assertOk()
            ->assertSee('lokasiMap', false)
            ->assertSee('Cari Alamat')
            ->assertSee('Gunakan Lokasi Saya (GPS)')
            ->assertSee('leaflet@1.9.4')
            ->assertSee('klik titik yang sesuai pada peta', false);
    }

    public function test_form_ubah_lokasi_menyediakan_peta_dengan_koordinat_tersimpan(): void
    {
        $clientId = DB::table('clients')->insertGetId([
            'code' => 'CL-MAP',
            'name' => 'Klien Peta Uji',
            'type' => 'Perkantoran',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locationId = DB::table('work_locations')->insertGetId([
            'client_id' => $clientId,
            'code' => 'LK-MAP',
            'name' => 'Lokasi Peta Uji',
            'address' => 'Medan, Sumatera Utara',
            'latitude' => 3.5952,
            'longitude' => 98.6722,
            'radius_m' => 100,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($this->admin())
            ->get(route('form.edit', ['slug' => 'lokasi', 'id' => $locationId]))
            ->assertOk()
            ->assertSee('lokasiMap', false)
            ->assertSee('3.5952')
            ->assertSee('98.6722')
            ->assertSee('Radius absensi (meter)');
    }

    public function test_pencarian_alamat_menggunakan_proxy_yang_memiliki_cache_dan_user_agent(): void
    {
        Cache::flush();
        $rateLimitKey = 'nominatim-global:'.sha1((string) config('app.url'));
        RateLimiter::clear($rateLimitKey);

        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([
                [
                    'lat' => '3.5952000',
                    'lon' => '98.6722000',
                    'display_name' => 'Jl. Gatot Subroto, Medan, Sumatera Utara, Indonesia',
                ],
            ], 200),
        ]);

        $this->actingAs($this->admin());

        $this->getJson(route('lokasi.geocode', ['q' => 'Jl. Gatot Subroto Medan']))
            ->assertOk()
            ->assertJsonPath('results.0.lat', '3.5952000')
            ->assertJsonPath('results.0.lon', '98.6722000');

        $this->getJson(route('lokasi.geocode', ['q' => 'Jl. Gatot Subroto Medan']))
            ->assertOk()
            ->assertJsonPath('cached', true);

        Http::assertSentCount(1);
        Http::assertSent(fn (ClientRequest $request): bool =>
            str_contains($request->url(), 'nominatim.openstreetmap.org/search')
            && $request->hasHeader('User-Agent')
            && $request['q'] === 'Jl. Gatot Subroto Medan'
        );
    }

    public function test_pencarian_geocoding_dibatasi_satu_per_detik_secara_global(): void
    {
        Cache::flush();
        $rateLimitKey = 'nominatim-global:'.sha1((string) config('app.url'));
        RateLimiter::clear($rateLimitKey);

        Http::fake([
            'https://nominatim.openstreetmap.org/search*' => Http::response([], 200),
        ]);

        $this->actingAs($this->admin());

        $this->getJson(route('lokasi.geocode', ['q' => 'Medan']))->assertOk();
        $this->getJson(route('lokasi.geocode', ['q' => 'Binjai']))
            ->assertStatus(429)
            ->assertJsonStructure(['message']);

        Http::assertSentCount(1);
    }

    public function test_pengguna_tanpa_hak_kelola_tidak_dapat_menggunakan_geocoding(): void
    {
        $user = User::factory()->create(['name' => 'Karyawan Peta']);
        $user->forceFill(['role' => Role::Karyawan])->save();

        $this->actingAs($user)
            ->getJson(route('lokasi.geocode', ['q' => 'Medan']))
            ->assertForbidden();
    }
}

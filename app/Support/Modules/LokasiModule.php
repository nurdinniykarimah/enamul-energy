<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use App\Support\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LokasiModule extends BaseModule
{
    public function slug(): string { return 'lokasi'; }

    public function table(): string { return 'work_locations'; }

    public function scoped(): bool { return false; }

    public function partial(): ?string { return 'modul.lokasi-geo'; }

    public function canCreate(User $u): bool { return $u->role === Role::Admin; }

    public function canEdit(User $u, object $rec): bool { return $u->role === Role::Admin; }

    public function createLabel(): string { return 'Tambah Lokasi'; }

    public function fields(User $u, ?object $rec): array
    {
        $clients = DB::table('clients')->where(fn ($q) => $q->where('is_active', true)->when($rec, fn ($q2) => $q2->orWhere('id', $rec->client_id)))
            ->orderBy('name')->pluck('name', 'id')->all();

        return [
            ['name' => 'client_id', 'label' => 'Klien', 'type' => 'select', 'options' => $clients, 'col' => 6, 'required' => true],
            ['name' => 'code', 'label' => 'Kode Lokasi', 'col' => 3, 'required' => true],
            ['name' => 'contact_name', 'label' => 'PIC Lokasi', 'col' => 3],
            ['name' => 'name', 'label' => 'Nama Lokasi', 'col' => 12, 'required' => true],
            ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'col' => 12],
            ['name' => 'latitude', 'label' => 'Latitude', 'type' => 'number', 'step' => 'any', 'col' => 4, 'help' => 'Terisi otomatis saat Anda memilih titik pada peta atau menggunakan GPS.'],
            ['name' => 'longitude', 'label' => 'Longitude', 'type' => 'number', 'step' => 'any', 'col' => 4, 'help' => 'Terisi otomatis saat Anda memilih titik pada peta atau menggunakan GPS.'],
            ['name' => 'radius_m', 'label' => 'Radius absensi (meter)', 'type' => 'number', 'col' => 4, 'required' => true, 'value' => $rec?->radius_m ?? Setting::int('default_radius_m'), 'help' => 'Lingkaran radius akan terlihat pada peta sebagai gambaran area absensi.'],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('work_locations', 'code')->ignore($rec?->id)],
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'radius_m' => ['required', 'integer', 'between:20,2000'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $id = $this->persist($data, $rec);
        $this->audit($rec ? 'Ubah lokasi' : 'Tambah lokasi', $id, $rec ? array_intersect_key((array) $rec, $data) : null, $data);

        return $rec ? 'Data lokasi diperbarui.' : 'Lokasi ditambahkan.';
    }

    public function actions(User $u, object $rec): array
    {
        if (! $this->canEdit($u, $rec)) {
            return [];
        }

        return [
            $this->link($rec),
            $this->post('toggle', $rec->is_active ? 'Nonaktifkan' : 'Aktifkan', 'outline-danger', 'none',
                $rec->is_active ? 'Lokasi dinonaktifkan. Data penempatan dan absensi tetap tersimpan.' : 'Lokasi akan diaktifkan kembali.'),
        ];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $this->persist(['is_active' => ! $rec->is_active], $rec);
        $this->audit('Ubah status lokasi', $rec->id, ['is_active' => (bool) $rec->is_active], ['is_active' => ! $rec->is_active]);

        return 'Status lokasi diperbarui.';
    }
}

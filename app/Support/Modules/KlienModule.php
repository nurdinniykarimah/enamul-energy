<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KlienModule extends BaseModule
{
    public function slug(): string { return 'klien'; }

    public function table(): string { return 'clients'; }

    public function scoped(): bool { return false; }

    public function canCreate(User $u): bool { return $u->role === Role::Admin; }

    public function canEdit(User $u, object $rec): bool { return $u->role === Role::Admin; }

    public function createLabel(): string { return 'Tambah Klien'; }

    public function fields(User $u, ?object $rec): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode Klien', 'col' => 4, 'required' => true],
            ['name' => 'name', 'label' => 'Nama Organisasi', 'col' => 8, 'required' => true],
            ['name' => 'type', 'label' => 'Jenis Organisasi', 'col' => 4, 'required' => true, 'help' => 'Contoh: Media, Rumah Sakit, Kampus, Perkantoran.'],
            ['name' => 'contact_name', 'label' => 'Nama PIC', 'col' => 4],
            ['name' => 'contact_phone', 'label' => 'No. Kontak PIC', 'type' => 'tel', 'col' => 4],
            ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea', 'col' => 12],
        ];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('clients', 'code')->ignore($rec?->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'max:50'],
            'contact_name' => ['nullable', 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\- ]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        $id = $this->persist($data, $rec);
        $this->audit($rec ? 'Ubah klien' : 'Tambah klien', $id, $rec ? (array) array_intersect_key((array) $rec, $data) : null, $data);

        return $rec ? 'Data klien diperbarui.' : 'Klien ditambahkan.';
    }

    public function actions(User $u, object $rec): array
    {
        if (! $this->canEdit($u, $rec)) {
            return [];
        }

        return [
            $this->link($rec),
            $this->post('toggle', $rec->is_active ? 'Nonaktifkan' : 'Aktifkan', 'outline-danger', 'none',
                $rec->is_active ? 'Klien dinonaktifkan. Data tidak dihapus.' : 'Klien akan diaktifkan kembali.'),
        ];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        $this->persist(['is_active' => ! $rec->is_active], $rec);
        $this->audit('Ubah status klien', $rec->id, ['is_active' => (bool) $rec->is_active], ['is_active' => ! $rec->is_active]);

        return 'Status klien diperbarui.';
    }
}

<?php

namespace App\Support\Modules;

use App\Models\User;
use Illuminate\Http\Request;

interface Module
{
    public function slug(): string;

    public function table(): string;

    /** Karyawan pemilik data, dipakai untuk membatasi akses per tim. null = tidak dibatasi. */
    public function ownerEmployeeId(object $rec): ?int;

    public function scoped(): bool;

    public function canCreate(User $u): bool;

    public function canEdit(User $u, object $rec): bool;

    public function createLabel(): string;

    /** @return array<int,array<string,mixed>> name, label, type, options, col, help, required, value */
    public function fields(User $u, ?object $rec): array;

    public function rules(User $u, ?object $rec): array;

    /** Menyimpan data yang sudah divalidasi, mengembalikan pesan sukses. */
    public function save(User $u, array $data, ?object $rec, Request $request): string;

    /** Tombol per baris: ['type'=>'link','label','url'] atau ['type'=>'post','key','label','style','note'=>none|optional|required,'confirm'] */
    public function actions(User $u, object $rec): array;

    public function perform(User $u, object $rec, string $action, ?string $note): string;

    public function partial(): ?string;

    /** Tampilan tambahan di atas tabel daftar (opsional). */
    public function listPartial(): ?string;

    public function multipart(): bool;
}

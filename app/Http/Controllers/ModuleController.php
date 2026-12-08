<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Modules\Module;
use App\Support\Modules\Registry;
use App\Support\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function create(Request $request, string $slug): View
    {
        $module = $this->module($request, $slug);
        abort_unless($module->canCreate($request->user()), 403, 'Anda tidak dapat menambah data ini.');

        return $this->form($request, $module, null);
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $module = $this->module($request, $slug);
        abort_unless($module->canCreate($request->user()), 403, 'Anda tidak dapat menambah data ini.');

        $data = $this->validated($request, $module, null);

        return redirect()->route($this->indexRoute($slug))->with('success', $module->save($request->user(), $data, null, $request));
    }

    public function edit(Request $request, string $slug, int $id): View
    {
        $module = $this->module($request, $slug);
        $rec = $this->load($request->user(), $module, $id);
        abort_unless($module->canEdit($request->user(), $rec), 403, 'Data ini tidak dapat diubah.');

        return $this->form($request, $module, $rec);
    }

    public function update(Request $request, string $slug, int $id): RedirectResponse
    {
        $module = $this->module($request, $slug);
        $rec = $this->load($request->user(), $module, $id);
        abort_unless($module->canEdit($request->user(), $rec), 403, 'Data ini tidak dapat diubah.');

        $data = $this->validated($request, $module, $rec);

        return redirect()->route($this->indexRoute($slug))->with('success', $module->save($request->user(), $data, $rec, $request));
    }

    public function act(Request $request, string $slug, int $id, string $action): RedirectResponse
    {
        $module = $this->module($request, $slug);
        $rec = $this->load($request->user(), $module, $id);

        $item = collect($module->actions($request->user(), $rec))->firstWhere('key', $action);
        abort_unless($item, 403, 'Tindakan ini tidak tersedia untuk Anda.');

        $note = $request->validate([
            'note' => [($item['note'] ?? 'none') === 'required' ? 'required' : 'nullable', 'string', 'min:3', 'max:500'],
        ], ['required' => 'Catatan/alasan wajib diisi.', 'min' => 'Catatan minimal 3 karakter.', 'max' => 'Catatan terlalu panjang.'])['note'] ?? null;

        return back()->with('success', $module->perform($request->user(), $rec, $action, $note));
    }

    /** Unduh lampiran (disimpan di storage privat). */
    public function attachment(Request $request, string $table, int $id)
    {
        $slug = Registry::attachmentTables()[$table] ?? null;
        abort_unless($slug, 404);

        $module = $this->module($request, $slug);
        $rec = $this->load($request->user(), $module, $id);
        abort_unless($rec->attachment && Storage::disk('local')->exists($rec->attachment), 404, 'Lampiran tidak ditemukan.');

        return Storage::disk('local')->download($rec->attachment);
    }

    /** Kembalikan CRUD klien/lokasi ke halaman gabungan setelah disimpan. */
    private function indexRoute(string $slug): string
    {
        return in_array($slug, ['klien', 'lokasi'], true) ? 'klien-lokasi' : $slug;
    }

    private function module(Request $request, string $slug): Module
    {
        $module = Registry::get($slug);
        abort_unless($module && $request->user()->accessTo($slug), 404);

        return $module;
    }

    private function load(User $user, Module $module, int $id): object
    {
        $rec = DB::table($module->table())->find($id);
        abort_unless($rec, 404);

        if ($module->scoped()) {
            $ids = Scope::employeeIds($user);
            $owner = $module->ownerEmployeeId($rec);
            abort_unless($ids === null || ($owner !== null && in_array($owner, $ids, true)), 403, 'Data di luar tanggung jawab Anda.');
        }

        return $rec;
    }

    private function form(Request $request, Module $module, ?object $rec): View
    {
        return view('modul.form', [
            'module' => $module,
            'rec' => $rec,
            'fields' => $module->fields($request->user(), $rec),
            'page' => config('menu.'.$module->slug()),
            'slug' => $module->slug(),
        ]);
    }

    private function validated(Request $request, Module $module, ?object $rec): array
    {
        $fields = $module->fields($request->user(), $rec);
        $attributes = collect($fields)->mapWithKeys(fn ($f) => [$f['name'] => $f['label']])->all();

        return $request->validate($module->rules($request->user(), $rec), [
            'required' => ':attribute wajib diisi.', 'required_with' => ':attribute wajib diisi bersama pasangannya.',
            'max' => ':attribute terlalu panjang atau terlalu besar.', 'min' => ':attribute terlalu kecil atau terlalu pendek.',
            'date' => ':attribute bukan tanggal yang valid.', 'date_format' => ':attribute bukan jam yang valid.',
            'numeric' => ':attribute harus berupa angka.', 'integer' => ':attribute harus berupa angka bulat.',
            'between' => ':attribute di luar rentang yang diizinkan.', 'exists' => ':attribute tidak ditemukan.',
            'in' => ':attribute tidak valid.', 'unique' => ':attribute sudah dipakai.', 'regex' => 'Format :attribute tidak valid.',
            'email' => 'Format :attribute tidak valid.', 'mimes' => ':attribute harus berformat PDF, JPG, atau PNG.',
            'file' => ':attribute harus berupa berkas.', 'after_or_equal' => ':attribute tidak boleh lebih awal dari batas yang ditentukan.',
            'different' => ':attribute tidak boleh sama.',
        ], $attributes);
    }
}

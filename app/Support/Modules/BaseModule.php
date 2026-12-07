<?php

namespace App\Support\Modules;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

abstract class BaseModule implements Module
{
    public function ownerEmployeeId(object $rec): ?int
    {
        return isset($rec->employee_id) ? (int) $rec->employee_id : null;
    }

    public function scoped(): bool
    {
        return true;
    }

    public function canCreate(User $u): bool
    {
        return false;
    }

    public function canEdit(User $u, object $rec): bool
    {
        return false;
    }

    public function createLabel(): string
    {
        return 'Tambah';
    }

    public function fields(User $u, ?object $rec): array
    {
        return [];
    }

    public function rules(User $u, ?object $rec): array
    {
        return [];
    }

    public function save(User $u, array $data, ?object $rec, Request $request): string
    {
        abort(403);
    }

    public function actions(User $u, object $rec): array
    {
        return [];
    }

    public function perform(User $u, object $rec, string $action, ?string $note): string
    {
        abort(403);
    }

    public function partial(): ?string
    {
        return null;
    }

    public function listPartial(): ?string
    {
        return null;
    }

    public function multipart(): bool
    {
        return false;
    }

    // ---- pembantu umum ----

    protected function link(object $rec, string $label = 'Ubah'): array
    {
        return ['type' => 'link', 'label' => $label, 'url' => route('form.edit', [$this->slug(), $rec->id])];
    }

    protected function post(string $key, string $label, string $style = 'outline-primary', string $note = 'none', ?string $confirm = null): array
    {
        return ['type' => 'post', 'key' => $key, 'label' => $label, 'style' => $style, 'note' => $note, 'confirm' => $confirm];
    }

    protected function audit(string $action, int $id, ?array $before = null, ?array $after = null, ?string $reason = null): void
    {
        AuditLog::note($action, $this->table(), $id, $before, $after, $reason);
    }

    protected function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    /** Simpan baris (insert atau update) dan kembalikan ID-nya. */
    protected function persist(array $data, ?object $rec): int
    {
        if ($rec) {
            DB::table($this->table())->where('id', $rec->id)->update($data + ['updated_at' => now()]);

            return (int) $rec->id;
        }

        return (int) DB::table($this->table())->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
    }

    protected function myEmployeeId(User $u): ?int
    {
        return $u->employee?->id;
    }

    /** Leader penanggung jawab karyawan tsb (bukan dirinya sendiri). */
    protected function isLeaderOf(User $u, int $employeeId): bool
    {
        $me = $this->myEmployeeId($u);

        return $u->role === Role::Leader && $me !== null && $me !== $employeeId && in_array($employeeId, Scope::employeeIds($u) ?? [], true);
    }

    /** Supervisor penanggung jawab, atau Direktur (eskalasi). */
    protected function isDecider(User $u, int $employeeId): bool
    {
        if ($u->role === Role::Direktur) {
            return true;
        }

        $me = $this->myEmployeeId($u);

        return $u->role === Role::Supervisor && $me !== null && $me !== $employeeId && in_array($employeeId, Scope::employeeIds($u) ?? [], true);
    }

    /** Karyawan yang boleh dipilih pengguna: dirinya dan timnya (semua bila Admin). */
    protected function employeeOptions(User $u, bool $excludeSelf = false, ?string $position = null): array
    {
        $ids = Scope::employeeIds($u);
        $me = $this->myEmployeeId($u);

        return DB::table('employees')->where('is_active', true)
            ->when($ids !== null, fn ($q) => $q->whereIn('id', $ids))
            ->when($excludeSelf && $me, fn ($q) => $q->where('id', '!=', $me))
            ->when($position, fn ($q) => $q->where('position', 'like', "%$position%"))
            ->orderBy('name')->get(['id', 'name', 'employee_code'])
            ->mapWithKeys(fn ($e) => [$e->id => "{$e->name} ({$e->employee_code})"])->all();
    }

    protected function locationOptions(bool $activeOnly = true): array
    {
        return DB::table('work_locations')->when($activeOnly, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    protected function storeFile(Request $request, string $field, string $dir): ?string
    {
        return $request->file($field)?->store("lampiran/$dir", 'local');
    }

    /** Tanggal + jam menjadi interval; selesai <= mulai berarti lewat tengah malam. */
    protected function interval(string $date, string $start, string $end): array
    {
        $from = \Carbon\Carbon::parse("$date $start");
        $to = \Carbon\Carbon::parse("$date $end");

        if ($to->lte($from)) {
            $to->addDay();
        }

        return [$from, $to];
    }
}

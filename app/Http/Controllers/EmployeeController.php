<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\EmployeeRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Support\Scope;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        // Supervisor dan Leader hanya melihat anggota tanggung jawabnya.
        $employees = Scope::limit(Employee::query(), 'id', Scope::employeeIds($request->user()))
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(fn ($q) => $q->where('employee_code', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('position', 'like', $like));
            })
            ->when(in_array($status, ['aktif', 'nonaktif'], true), fn ($query) => $query->where('is_active', $status === 'aktif'))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('karyawan.index', compact('employees', 'search', 'status') + $this->shared($request));
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Employee);
    }

    public function store(EmployeeRequest $request): RedirectResponse
    {
        $employee = DB::transaction(function () use ($request) {
            $employee = Employee::create($request->validated());
            AuditLog::record('Tambah karyawan', $employee, null, ['employee_code' => $employee->employee_code, 'name' => $employee->name]);

            return $employee;
        });

        return redirect()->route('karyawan.show', $employee)->with('success', 'Data karyawan berhasil disimpan.');
    }

    public function show(Request $request, Employee $employee): View
    {
        $ids = Scope::employeeIds($request->user());
        abort_unless($ids === null || in_array($employee->id, $ids), 403, 'Karyawan di luar tanggung jawab Anda.');

        return view('karyawan.show', compact('employee') + $this->shared($request));
    }

    public function edit(Request $request, Employee $employee): View
    {
        return $this->form($request, $employee);
    }

    public function update(EmployeeRequest $request, Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($request, $employee) {
            $employee->fill($request->validated());
            $changes = $employee->getDirty();

            if ($changes === []) {
                return;
            }

            $before = array_intersect_key($employee->getRawOriginal(), $changes);
            $employee->save();
            // Alamat dan No. HP tidak disalin ke log, cukup dicatat bahwa nilainya berubah.
            $hidden = array_flip(['phone', 'address']);
            $mask = fn (array $values) => array_replace($values, array_map(fn () => '(diubah)', array_intersect_key($values, $hidden)));
            AuditLog::record('Ubah karyawan', $employee, $mask($before), $mask($changes));
        });

        return redirect()->route('karyawan.show', $employee)->with('success', 'Perubahan berhasil disimpan.');
    }

    public function toggleStatus(Request $request, Employee $employee): RedirectResponse
    {
        $account = $employee->user;

        abort_if($account && $account->is($request->user()), 403, 'Anda tidak dapat mengubah status kerja Anda sendiri.');
        abort_if($account && in_array($account->role, [Role::Direktur, Role::Komisaris], true), 403, 'Status ini tidak dapat diubah dari akun Anda.');

        $data = $request->validate([
            'employment_status' => ['required', Rule::in(array_keys(Employee::STATUSES))],
            'status_effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'required' => 'Status, tanggal efektif, dan alasan wajib diisi.',
            'date' => 'Tanggal efektif tidak valid.',
            'in' => 'Status tidak dikenal.',
            'max' => 'Alasan terlalu panjang.',
        ]);

        // Pengaktifan kembali berlaku seketika, jadi tanggalnya tidak boleh di masa depan.
        if ($data['employment_status'] === 'active' && Carbon::parse($data['status_effective_date'])->isAfter(today())) {
            throw ValidationException::withMessages(['status_effective_date' => 'Tanggal pengaktifan tidak boleh di masa depan.']);
        }

        DB::transaction(function () use ($data, $employee) {
            $before = ['employment_status' => $employee->employment_status];

            $employee->forceFill([
                'employment_status' => $data['employment_status'],
                'status_effective_date' => $data['status_effective_date'],
                'is_active' => $data['employment_status'] === 'active'
                    || Carbon::parse($data['status_effective_date'])->isAfter(today()),
            ])->save();

            AuditLog::record('Ubah status karyawan', $employee, $before, [
                'employment_status' => $data['employment_status'],
                'status_effective_date' => $data['status_effective_date'],
            ], $data['reason']);
        });

        return redirect()->route('karyawan.show', $employee)->with('success', 'Status karyawan diperbarui.');
    }

    private function form(Request $request, Employee $employee): View
    {
        // Akun yang belum tertaut, ditambah akun milik karyawan yang sedang diubah.
        $users = User::query()
            ->where(fn ($query) => $query->whereNotIn('role', [Role::Direktur->value, Role::Komisaris->value])
                ->when($employee->user_id, fn ($q) => $q->orWhere('id', $employee->user_id)))
            ->where(fn ($query) => $query->whereDoesntHave('employee')
                ->when($employee->user_id, fn ($q) => $q->orWhere('id', $employee->user_id)))
            ->orderBy('name')
            ->get();

        return view('karyawan.form', compact('employee', 'users') + $this->shared($request));
    }

    private function shared(Request $request): array
    {
        return [
            'page' => config('menu.karyawan'),
            'canManage' => $request->user()->accessTo('karyawan') === 'kelola',
            'showContacts' => $request->user()->canSeeContacts(),
        ];
    }
}

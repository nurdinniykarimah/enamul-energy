<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Support\Scope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            AuditLog::record('Tambah karyawan', $employee, null, $request->validated());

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
            AuditLog::record('Ubah karyawan', $employee, $before, $changes);
        });

        return redirect()->route('karyawan.show', $employee)->with('success', 'Perubahan berhasil disimpan.');
    }

    public function toggleStatus(Employee $employee): RedirectResponse
    {
        DB::transaction(function () use ($employee) {
            $before = $employee->is_active;
            $employee->is_active = ! $before;
            $employee->save();
            AuditLog::record('Ubah status karyawan', $employee, ['is_active' => $before], ['is_active' => ! $before]);
        });

        return redirect()->route('karyawan.show', $employee)->with('success', 'Status karyawan diperbarui.');
    }

    private function form(Request $request, Employee $employee): View
    {
        // Akun yang belum tertaut, ditambah akun milik karyawan yang sedang diubah.
        $users = User::query()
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

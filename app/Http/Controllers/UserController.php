<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));
        $role = (string) $request->query('peran');

        $users = User::query()
            ->where(fn ($q) => $q->whereNull('approval_status')->orWhere('approval_status', '!=', 'pending'))
            ->when($search !== '', fn ($query) => $query->where(fn ($q) => $q
                ->where('name', 'like', "%$search%")->orWhere('email', 'like', "%$search%")))
            ->when(Role::tryFrom($role), fn ($query) => $query->where('role', $role))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $pending = User::where('approval_status', 'pending')->orderBy('created_at')->get();
        $freeEmployees = $pending->isEmpty() ? collect() : Employee::whereNull('user_id')->where('is_active', true)->orderBy('name')->get(['id', 'name', 'employee_code']);

        return view('pengguna.index', compact('users', 'search', 'role', 'pending', 'freeEmployees') + ['page' => config('menu.pengguna'), 'roles' => $request->user()->manageableRoles()]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new User);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data) {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => $data['role'],
                'must_change_password' => true,
            ])->save();

            $this->linkEmployee($user, $data['employee_id'] ?? null);
            AuditLog::record('Tambah akun', $user, null, ['email' => $user->email, 'role' => $data['role']]);
        });

        return redirect()->route('pengguna')->with('success', 'Akun dibuat. Pengguna wajib mengganti password saat login pertama.');
    }

    public function edit(Request $request, User $user): View
    {
        $this->ensureManageable($request, $user);

        return $this->form($request, $user);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        abort_if($user->is($request->user()) && $data['role'] !== $user->role->value, 403, 'Anda tidak dapat mengubah peran sendiri.');

        DB::transaction(function () use ($data, $user) {
            $before = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role->value, 'employee_id' => $user->employee()->value('id')];

            $user->forceFill(['name' => $data['name'], 'email' => $data['email'], 'role' => $data['role']])->save();
            $this->linkEmployee($user, $data['employee_id'] ?? null);

            AuditLog::record('Ubah akun', $user, $before, [
                'name' => $data['name'], 'email' => $data['email'], 'role' => $data['role'], 'employee_id' => $data['employee_id'] ?? null,
            ]);
        });

        return redirect()->route('pengguna')->with('success', 'Akun diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($request, $user);
        abort_if($user->is($request->user()), 403, 'Anda tidak dapat menonaktifkan akun sendiri.');

        DB::transaction(function () use ($user) {
            $before = $user->is_active;
            $user->forceFill(['is_active' => ! $before, 'remember_token' => Str::random(60)])->save();
            AuditLog::record('Ubah status akun', $user, ['is_active' => $before], ['is_active' => ! $before]);
        });

        return redirect()->route('pengguna')->with('success', 'Status akun diperbarui.');
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $this->ensureManageable($request, $user);
        abort_if($user->is($request->user()), 403, 'Gunakan menu Ganti Password untuk akun sendiri.');

        $data = $request->validate(
            ['password' => ['required', 'string', 'min:8']],
            ['required' => 'Password baru wajib diisi.', 'min' => 'Password baru minimal 8 karakter.']
        );

        DB::transaction(function () use ($user, $data) {
            $user->forceFill(['password' => $data['password'], 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            AuditLog::record('Reset password', $user);
        });

        return redirect()->route('pengguna.edit', $user)->with('success', 'Password direset. Pengguna wajib menggantinya saat login.');
    }

    private function ensureManageable(Request $request, User $user): void
    {
        abort_unless($request->user()->canManageAccount($user), 403, 'Anda tidak berwenang mengelola akun ini.');
    }

    private function linkEmployee(User $user, int|string|null $employeeId): void
    {
        Employee::where('user_id', $user->id)->where('id', '!=', $employeeId ?? 0)->update(['user_id' => null]);

        if ($employeeId) {
            Employee::whereKey($employeeId)->update(['user_id' => $user->id]);
        }
    }

    private function form(Request $request, User $user): View
    {
        $employees = Employee::query()
            ->where(fn ($query) => $query->whereNull('user_id')->when($user->exists, fn ($q) => $q->orWhere('user_id', $user->id)))
            ->orderBy('name')
            ->get();

        return view('pengguna.form', [
            'page' => config('menu.pengguna'),
            'account' => $user,
            'employees' => $employees,
            'roles' => $request->user()->manageableRoles(),
            'linked' => $user->exists ? $user->employee()->value('id') : null,
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RegistrationApprovalController extends Controller
{
    public function approve(Request $request, User $user): RedirectResponse
    {
        abort_unless(($user->approval_status ?? '') === 'pending', 404);

        $roles = array_map(fn ($r) => $r->value, $request->user()->manageableRoles());

        $data = $request->validate([
            'role' => ['required', Rule::in($roles)],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
        ], ['role.required' => 'Pilih peran untuk akun ini.', 'role.in' => 'Anda tidak berwenang memberikan peran tersebut.']);

        if (! empty($data['employee_id']) && Employee::whereKey($data['employee_id'])->whereNotNull('user_id')->exists()) {
            return back()->withErrors(['employee_id' => 'Karyawan tersebut sudah memiliki akun.']);
        }

        DB::transaction(function () use ($user, $data, $request) {
            $user->forceFill(['role' => $data['role'], 'is_active' => true, 'approval_status' => 'approved'])->save();

            if (! empty($data['employee_id'])) {
                Employee::whereKey($data['employee_id'])->update(['user_id' => $user->id]);
            }

            AuditLog::record('Setujui pendaftaran', $user, ['approval_status' => 'pending'], ['approval_status' => 'approved', 'role' => $data['role'], 'employee_id' => $data['employee_id'] ?? null]);
        });

        return redirect()->route('pengguna')->with('success', 'Pendaftaran '.$user->name.' disetujui. Akun sudah dapat dipakai.');
    }

    public function reject(Request $request, User $user): RedirectResponse
    {
        abort_unless(($user->approval_status ?? '') === 'pending', 404);

        DB::transaction(function () use ($user) {
            $user->forceFill(['is_active' => false, 'approval_status' => 'rejected'])->save();
            AuditLog::record('Tolak pendaftaran', $user, ['approval_status' => 'pending'], ['approval_status' => 'rejected']);
        });

        return redirect()->route('pengguna')->with('success', 'Pendaftaran '.$user->name.' ditolak.');
    }
}

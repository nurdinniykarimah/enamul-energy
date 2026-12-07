<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Notify;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.daftar');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'kode_karyawan' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'role' => 'karyawan',
                'is_active' => false,
                'approval_status' => 'pending',
                'must_change_password' => false,
            ])->save();

            AuditLog::create([
                'action' => 'Pendaftaran akun',
                'entity' => 'users',
                'entity_id' => $user->id,
                'after' => ['email' => $user->email, 'kode_karyawan' => $data['kode_karyawan'] ?? null],
                'ip_address' => request()->ip(),
            ]);

            return $user;
        });

        Notify::roles(['admin'], 'Pendaftaran akun baru', $user->name.' ('.$user->email.') menunggu persetujuan.', route('pengguna'));

        return redirect()->route('login')->with('success', 'Pendaftaran berhasil. Akun Anda dapat dipakai setelah disetujui Administrasi.');
    }
}

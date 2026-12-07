<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        abort_if($request->user()->isBlocked(), 403);

        return view('akun.password', [
            'page' => ['group' => 'Akun', 'title' => 'Ganti Password', 'desc' => 'Ubah password akun Anda.'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_if($request->user()->isBlocked(), 403);

        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'required' => 'Semua kolom wajib diisi.',
            'current_password' => 'Password lama salah.',
            'min' => 'Password baru minimal 8 karakter.',
            'confirmed' => 'Konfirmasi password tidak sama.',
            'different' => 'Password baru harus berbeda dari password lama.',
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->regenerate();
        AuditLog::record('Ganti password', $user);

        return redirect()->route('dashboard')->with('success', 'Password berhasil diganti.');
    }
}

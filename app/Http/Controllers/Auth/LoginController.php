<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $key = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Terlalu banyak percobaan. Coba lagi dalam '.RateLimiter::availableIn($key).' detik.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $this->logFailure($credentials['email']);

            throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        }

        $approval = $request->user()->approval_status ?? 'approved';

        if ($approval !== 'approved') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages(['email' => $approval === 'pending'
                ? 'Pendaftaran Anda masih menunggu persetujuan Administrasi. Anda dapat masuk setelah akun disetujui.'
                : 'Pendaftaran Anda ditolak. Hubungi Administrasi bila ini keliru.']);
        }

        if ($request->user()->isBlocked()) {
            Auth::logout();
            $this->logFailure($credentials['email']);

            throw ValidationException::withMessages(['email' => 'Akun Anda tidak aktif. Hubungi Administrasi.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        AuditLog::record('Login', $request->user());

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        AuditLog::record('Logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function logFailure(string $email): void
    {
        AuditLog::create([
            'action' => 'Login gagal',
            'entity' => 'users',
            'entity_id' => User::where('email', $email)->value('id') ?? 0,
            'after' => ['email' => Str::limit($email, 100)],
            'ip_address' => request()->ip(),
        ]);
    }
}

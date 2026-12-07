<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    public function handle(Request $request, Closure $next, string $page, ?string $level = null): Response
    {
        $user = $request->user();

        Employee::applyDueStatus();

        if ($user?->isBlocked()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            abort(403, 'Akun Anda sudah tidak aktif.');
        }

        $access = $user?->accessTo($page);

        abort_unless($access && ($level === null || $access === $level), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}

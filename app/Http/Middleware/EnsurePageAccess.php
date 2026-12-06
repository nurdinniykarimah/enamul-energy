<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePageAccess
{
    public function handle(Request $request, Closure $next, string $page, ?string $level = null): Response
    {
        $user = $request->user();

        $access = $user?->is_active ? $user->accessTo($page) : null;

        abort_unless($access && ($level === null || $access === $level), 403, 'Anda tidak memiliki akses ke halaman ini.');

        return $next($request);
    }
}

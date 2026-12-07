<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($search !== '', fn ($query) => $query->where(function ($q) use ($search) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhere('entity', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhere('entity_id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('pages.riwayat', [
            'page' => config('menu.riwayat-aktivitas'),
            'logs' => $logs,
            'search' => $search,
        ]);
    }
}

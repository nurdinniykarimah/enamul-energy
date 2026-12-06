<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function __invoke(): View
    {
        return view('pages.riwayat', [
            'page' => config('menu.riwayat-aktivitas'),
            'logs' => AuditLog::with('user')->latest('id')->paginate(20),
        ]);
    }
}

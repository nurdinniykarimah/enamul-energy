<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Support\Modules\Registry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JadwalSalinController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === Role::Admin, 403);

        $data = $request->validate(['sumber' => ['required', 'date']], ['required' => 'Tanggal awal minggu sumber wajib diisi.', 'date' => 'Tanggal tidak valid.']);

        return back()->with('success', Registry::get('jadwal')->copyWeek($data['sumber']));
    }
}

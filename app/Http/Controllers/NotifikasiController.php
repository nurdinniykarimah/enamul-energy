<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $items = DB::table('app_notifications')->where('user_id', $request->user()->id)->orderByDesc('id')->paginate(20);

        return view('notifikasi.index', compact('items'));
    }

    /** Buka notifikasi: tandai dibaca lalu arahkan ke halaman tujuan (hanya alamat internal). */
    public function buka(Request $request, int $id): RedirectResponse
    {
        $n = DB::table('app_notifications')->where('id', $id)->where('user_id', $request->user()->id)->first();
        abort_if(! $n, 404);

        DB::table('app_notifications')->where('id', $id)->update(['read_at' => now()]);

        $url = $n->url;
        $internal = $url && str_starts_with($url, url('/'));

        return redirect($internal ? $url : route('notifikasi'));
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        DB::table('app_notifications')->where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}

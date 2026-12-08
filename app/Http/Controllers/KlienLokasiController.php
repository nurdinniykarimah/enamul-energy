<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Support\Scope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class KlienLokasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $search = trim((string) $request->query('q', ''));
        $locationIds = Scope::locationIds($user);

        $clientQuery = DB::table('clients as c')->select('c.*')->orderBy('c.name');

        // Supervisor, Leader, dan Karyawan hanya melihat klien yang memiliki
        // lokasi dalam cakupan penempatan aktif mereka.
        if ($locationIds !== null) {
            $clientQuery->whereExists(function ($query) use ($locationIds) {
                $query->selectRaw('1')
                    ->from('work_locations as scoped_locations')
                    ->whereColumn('scoped_locations.client_id', 'c.id')
                    ->whereIn('scoped_locations.id', $locationIds);
            });
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $clientQuery->where(function ($query) use ($like) {
                $query->where('c.code', 'like', $like)
                    ->orWhere('c.name', 'like', $like)
                    ->orWhere('c.type', 'like', $like)
                    ->orWhereExists(function ($locations) use ($like) {
                        $locations->selectRaw('1')
                            ->from('work_locations as search_locations')
                            ->whereColumn('search_locations.client_id', 'c.id')
                            ->where(function ($matches) use ($like) {
                                $matches->where('search_locations.code', 'like', $like)
                                    ->orWhere('search_locations.name', 'like', $like)
                                    ->orWhere('search_locations.address', 'like', $like);
                            });
                    });
            });
        }

        $clients = $clientQuery->get();
        $clientIds = $clients->pluck('id');

        $locationQuery = DB::table('work_locations')
            ->whereIn('client_id', $clientIds)
            ->when($locationIds !== null, fn ($query) => $query->whereIn('id', $locationIds))
            ->orderBy('name');

        $locations = $locationQuery->get();
        $locationsByClient = $locations->groupBy('client_id');
        $visibleLocationIds = $locations->pluck('id')->all();

        // Nama penanggung jawab diambil dari penempatan aktif agar daftar
        // lokasi menunjukkan leader dan supervisor yang benar-benar ditugaskan.
        $managersByLocation = $visibleLocationIds === []
            ? collect()
            : DB::table('assignments as a')
                ->join('employees as leader', 'leader.id', '=', 'a.leader_id')
                ->join('employees as supervisor', 'supervisor.id', '=', 'a.supervisor_id')
                ->whereIn('a.work_location_id', $visibleLocationIds)
                ->where('a.status', 'aktif')
                ->select([
                    'a.work_location_id',
                    'leader.name as leader_name',
                    'supervisor.name as supervisor_name',
                ])
                ->orderBy('a.id')
                ->get()
                ->groupBy('work_location_id')
                ->map(fn ($rows) => $rows->first());

        return view('pages.klien-lokasi', [
            'slug' => 'klien-lokasi',
            'page' => config('menu.klien-lokasi'),
            'search' => $search,
            'clients' => $clients,
            'locationsByClient' => $locationsByClient,
            'managersByLocation' => $managersByLocation,
            'canManage' => $user->role === Role::Admin,
            'showClientContacts' => $user->canSeeContacts(),
        ]);
    }
}

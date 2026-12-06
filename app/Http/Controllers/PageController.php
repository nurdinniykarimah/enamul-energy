<?php

namespace App\Http\Controllers;

use App\Support\DashboardData;
use App\Support\PageData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $slug = $request->route()->getName();
        $page = config("menu.$slug");
        $user = $request->user();

        $data = [
            'slug' => $slug,
            'page' => $page,
            'access' => $user->accessTo($slug),
            'search' => trim((string) $request->query('q')),
            'date' => (string) $request->query('tanggal'),
            'paginator' => null,
            'rows' => $page['rows'] ?? [],
        ];

        if ($slug === 'dashboard') {
            $data += DashboardData::for($user);
        }

        if ($slug === 'absensi-saya') {
            $data['today'] = DB::table('schedules as s')
                ->join('work_locations as l', 'l.id', '=', 's.work_location_id')
                ->leftJoin('attendances as a', 'a.schedule_id', '=', 's.id')
                ->where('s.employee_id', $user->employee?->id ?? 0)
                ->where('s.work_date', today()->toDateString())
                ->select('s.*', 'l.name as location', 'a.check_in_at', 'a.check_out_at')
                ->first();
        }

        if ($definition = PageData::for($slug, $user)) {
            $query = $definition['query'];

            if ($data['search'] !== '') {
                $query->where(function ($q) use ($definition, $data) {
                    foreach ($definition['search'] as $column) {
                        $q->orWhere($column, 'like', '%'.$data['search'].'%');
                    }
                });
            }

            if ($definition['dateColumn'] && preg_match('/^\d{4}-\d{2}-\d{2}$/', $data['date'])) {
                $query->where($definition['dateColumn'], $data['date']);
            }

            $data['paginator'] = $query->paginate(15)->withQueryString();
            $data['rows'] = $data['paginator']->getCollection()->map($definition['row'])->all();
            $data['hasDate'] = (bool) $definition['dateColumn'];
        }

        return view($page['view'] ?? 'pages.module', $data);
    }
}

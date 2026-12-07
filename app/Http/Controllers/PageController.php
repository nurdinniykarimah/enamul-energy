<?php

namespace App\Http\Controllers;

use App\Support\Attendance;
use App\Support\DashboardData;
use App\Support\Modules\Registry;
use App\Support\PageData;
use App\Support\Streak;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $slug = $request->route()->getName();
        $page = config("menu.$slug");
        $user = $request->user();
        $module = Registry::get($slug);

        $data = [
            'slug' => $slug,
            'page' => $page,
            'access' => $user->accessTo($slug),
            'search' => trim((string) $request->query('q')),
            'date' => (string) $request->query('tanggal'),
            'paginator' => null,
            'rows' => $page['rows'] ?? [],
            'hasDate' => false,
            'module' => $module,
            'canCreate' => $module?->canCreate($user) ?? false,
            'records' => [],
            'rowActions' => [],
        ];

        if ($slug === 'dashboard') {
            $data += DashboardData::for($user);
        }

        if ($slug === 'absensi-saya') {
            $self = $user->employee?->id ?? 0;
            $from = today()->subDays(29);
            $data['slots'] = $self ? Attendance::slots($self) : collect();
            $data['streakDates'] = Streak::dates($from, today());
            $data['streakRows'] = $self ? Streak::rows([$self], $from, today()) : [];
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
            $items = $data['paginator']->getCollection();
            $data['records'] = $items->all();
            $data['rows'] = $items->map($definition['row'])->all();
            $data['hasDate'] = (bool) $definition['dateColumn'];

            if ($module) {
                foreach ($items as $i => $rec) {
                    $data['rowActions'][$i] = $module->actions($user, $rec);
                }
            }
        }

        return view($page['view'] ?? 'pages.module', $data);
    }
}

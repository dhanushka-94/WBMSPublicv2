<?php

namespace App\Http\Controllers;

use App\Services\MissedReadingService;
use App\Support\TablePage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MissedReadingReportController extends Controller
{
    public function index(Request $request, MissedReadingService $service): View
    {
        $months = $service->months();
        $currentMonth = now()->format('Y-m');
        $month = $service->resolveMonth($months, $request->input('month'));

        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();

        $base = $service->baseQuery();
        $monthly = $service->monthlySummary($base, $months);
        $divisions = $service->divisionBreakdown($base, $service->readCustomerIds($base, $month));

        // Display shape of the missed customers (placeholders instead of nulls).
        $missed = $service->missedRows($base, $month)->map(fn (array $r) => [
            'ref' => $r['ref'],
            'account' => $r['account'],
            'id' => $r['id'],
            'name' => $r['name'],
            'division' => $r['division'] ?? '—',
            'phone' => $r['phone'],
            'address' => $r['address'],
            'meter' => $r['meter'] ?? '—',
            'last_reading' => $r['last_reading_date'] ? Carbon::parse($r['last_reading_date'])->format('d M Y') : 'Never',
            'outstanding' => $r['outstanding'],
        ]);

        $search = trim((string) $request->input('q', ''));
        $filtered = $search === ''
            ? $missed
            : $missed->filter(function (array $row) use ($search) {
                $needle = mb_strtolower($search);

                return str_contains(mb_strtolower(implode(' ', [$row['ref'], $row['name'], $row['phone'], $row['address'], $row['meter']])), $needle);
            })->values();

        return view('reports.missed-readings', [
            'months' => $months,
            'month' => $month,
            'monthLabel' => $start->format('F Y'),
            'isCurrentMonth' => $month === $currentMonth,
            'selected' => $monthly->firstWhere('key', $month),
            'monthly' => $monthly,
            'divisions' => $divisions,
            'totals' => [
                'customers' => $monthly->first()['customers'] ?? 0,
                'missed' => $missed->count(),
                'owing' => $missed->where('outstanding', '>', 0)->count(),
                'outstanding' => $missed->sum('outstanding'),
                'no_phone' => $missed->filter(fn (array $r) => $r['phone'] === '')->count(),
            ],
            'search' => $search,
            'rows' => TablePage::collection($filtered, 'page'),
            'matches' => $filtered->count(),
        ]);
    }
}

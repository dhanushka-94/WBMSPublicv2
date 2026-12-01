<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MissedReadingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Missed readings for the reader app: active customers with a meter and no reading in a calendar month.
 * Readers see their own route. Admins can pass scope=all for every customer.
 */
class MissedReadingApiController extends Controller
{
    public function __construct(private MissedReadingService $service)
    {
    }

    /**
     * Every month with customers, read and missed counts (newest first), for a month picker.
     */
    public function summary(Request $request): JsonResponse
    {
        $scope = $this->scope($request);
        $base = $this->service->baseQuery($scope['query']);
        $months = $this->service->months();

        return response()->json([
            'success' => true,
            'data' => [
                'scope' => $scope['name'],
                'default_month' => $this->service->resolveMonth($months, null),
                'current_month' => now()->format('Y-m'),
                'months' => $this->service->monthlySummary($base, $months)->values(),
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * Customers who were not read in a month.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'month' => 'nullable|date_format:Y-m',
            'division_id' => 'nullable|integer',
            'q' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:200',
        ]);

        $scope = $this->scope($request);
        $months = $this->service->months();
        $month = $this->service->resolveMonth($months, $request->input('month'));
        $currentMonth = now()->format('Y-m');

        $base = $this->service->baseQuery($scope['query']);
        $divisionId = $request->input('division_id');
        if ($divisionId) {
            $base->where('customers.division_id', (int) $divisionId);
        }

        $rows = $this->service->missedRows($base, $month);
        $summary = $this->service->monthlySummary($base, $months)->firstWhere('key', $month);
        $divisions = $this->service->divisionBreakdown($base, $this->service->readCustomerIds($base, $month));

        $search = mb_strtolower(trim((string) $request->input('q', '')));
        $filtered = $search === ''
            ? $rows
            : $rows->filter(fn (array $r) => str_contains(
                mb_strtolower(implode(' ', [$r['ref'], $r['account'], $r['name'], $r['phone'], $r['address'], $r['meter']])),
                $search
            ))->values();

        $perPage = (int) $request->input('per_page', 50);
        $page = (int) $request->input('page', 1);
        $total = $filtered->count();

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month,
                'month_label' => Carbon::createFromFormat('!Y-m', $month)->format('F Y'),
                'in_progress' => $month === $currentMonth,
                'scope' => $scope['name'],
                'summary' => [
                    'customers' => $summary['customers'] ?? 0,
                    'read' => $summary['read'] ?? 0,
                    'missed' => $summary['missed'] ?? 0,
                    'miss_rate' => $summary['rate'] ?? 0,
                    'owing' => $rows->where('outstanding', '>', 0)->count(),
                    'outstanding' => round($rows->sum('outstanding'), 2),
                    'no_phone' => $rows->filter(fn (array $r) => $r['phone'] === '')->count(),
                ],
                'by_division' => $divisions->values(),
                'customers' => $filtered->forPage($page, $perPage)->values()->map(fn (array $r) => [
                    'id' => $r['id'],
                    'connection_number' => $r['account'],
                    'reference_number' => $r['ref'],
                    'name' => $r['name'],
                    'phone' => $r['phone'] !== '' ? $r['phone'] : null,
                    'address' => $r['address'],
                    'division_id' => $r['division_id'],
                    'division_name' => $r['division'],
                    'meter_id' => $r['meter_id'],
                    'meter_number' => $r['meter'],
                    'last_reading_date' => $r['last_reading_date'],
                    'outstanding' => round($r['outstanding'], 2),
                ]),
            ],
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
            'timestamp' => now()->toISOString(),
        ]);
    }

    /**
     * @return array{name: string, query: ?\Illuminate\Database\Eloquent\Builder}
     */
    private function scope(Request $request): array
    {
        $user = Auth::user();

        if ($request->input('scope') === 'all' && ($user->isAdmin() || $user->isSuperAdmin())) {
            return ['name' => 'all', 'query' => null];
        }

        return ['name' => 'route', 'query' => $user->assignedRouteCustomers()];
    }
}

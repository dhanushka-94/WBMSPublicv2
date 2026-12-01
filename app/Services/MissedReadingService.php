<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\MeterReading;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who was not read in a given month. Shared by the web report and the mobile API.
 *
 * A missed reading means an active customer with a meter and no meter reading dated in that calendar month.
 */
class MissedReadingService
{
    private const OUTSTANDING_STATUSES = ['generated', 'sent', 'overdue'];

    /**
     * Every calendar month from the earliest reading or bill up to the current month, newest first.
     */
    public function months(): Collection
    {
        $dates = collect([
            MeterReading::query()->min('reading_date'),
            Bill::query()->min('billing_period_from'),
        ])->filter()->map(fn ($d) => Carbon::parse($d)->startOfMonth());

        $cursor = ($dates->min() ?? now())->copy()->startOfMonth();
        $last = now()->startOfMonth();

        $list = [];
        while ($cursor->lessThanOrEqualTo($last)) {
            $list[] = $cursor->format('Y-m');
            $cursor->addMonth();
        }

        return collect(array_reverse($list))->values();
    }

    /**
     * The requested month when it is in the list, otherwise the latest finished month
     * (so the list is not cut short by a month that is still running).
     */
    public function resolveMonth(Collection $months, ?string $requested): string
    {
        if ($requested !== null && $months->contains($requested)) {
            return $requested;
        }

        $currentMonth = now()->format('Y-m');

        return $months->first(fn (string $m) => $m < $currentMonth) ?? $months->first();
    }

    /**
     * Active customers that have a meter, optionally narrowed by an already scoped customer query
     * (for example a reader's route).
     */
    public function baseQuery(?Builder $scope = null): Builder
    {
        return ($scope ?? Customer::query()->where('status', 'active'))->whereHas('waterMeters');
    }

    /**
     * Customers, read and missed for every month in the list.
     */
    public function monthlySummary(Builder $base, Collection $months): Collection
    {
        $customerIds = (clone $base)->pluck('customers.id');
        $total = $customerIds->count();
        $currentMonth = now()->format('Y-m');

        $readByMonth = collect();
        foreach ($customerIds->chunk(1000) as $chunk) {
            $rows = DB::table('meter_readings as r')
                ->join('water_meters as w', 'w.id', '=', 'r.water_meter_id')
                ->whereIn('w.customer_id', $chunk->all())
                ->selectRaw("DATE_FORMAT(r.reading_date, '%Y-%m') as month_key, w.customer_id")
                ->groupBy('month_key', 'w.customer_id')
                ->get();

            foreach ($rows as $row) {
                $readByMonth[$row->month_key] = ($readByMonth[$row->month_key] ?? 0) + 1;
            }
        }

        return $months->map(function (string $m) use ($readByMonth, $total, $currentMonth) {
            $read = (int) ($readByMonth[$m] ?? 0);

            return [
                'key' => $m,
                'label' => Carbon::createFromFormat('!Y-m', $m)->format('F Y'),
                'in_progress' => $m === $currentMonth,
                'customers' => $total,
                'read' => $read,
                'missed' => $total - $read,
                'rate' => $total > 0 ? round(($total - $read) * 100 / $total, 1) : 0,
            ];
        });
    }

    /**
     * Customers (in the base query) that were read in the month, as a set keyed by customer id.
     */
    public function readCustomerIds(Builder $base, string $month): Collection
    {
        [$startDate, $endDate] = $this->monthRange($month);
        $customerIds = (clone $base)->pluck('customers.id');

        $ids = collect();
        foreach ($customerIds->chunk(1000) as $chunk) {
            $ids = $ids->merge(
                DB::table('meter_readings as r')
                    ->join('water_meters as w', 'w.id', '=', 'r.water_meter_id')
                    ->whereIn('w.customer_id', $chunk->all())
                    ->whereBetween('r.reading_date', [$startDate, $endDate])
                    ->distinct()
                    ->pluck('w.customer_id')
            );
        }

        return $ids->flip();
    }

    /**
     * Read and missed counts per division for the month.
     */
    public function divisionBreakdown(Builder $base, Collection $readIds): Collection
    {
        return (clone $base)->with('division:id,name')->get(['customers.id', 'customers.division_id'])
            ->groupBy(fn (Customer $c) => $c->division?->name ?? 'No division')
            ->map(function (Collection $group) use ($readIds) {
                $missed = $group->filter(fn (Customer $c) => ! $readIds->has($c->id))->count();

                return [
                    'division_id' => $group->first()->division_id,
                    'total' => $group->count(),
                    'missed' => $missed,
                    'read' => $group->count() - $missed,
                ];
            })
            ->sortByDesc('missed')
            ->map(fn (array $d, string $name) => $d + ['name' => $name])
            ->values();
    }

    /**
     * Customers with no reading in the month, ordered by account number.
     * Each row: id, ref, account, name, division_id, division, phone, address, meter_id, meter,
     * last_reading_date (before the month, or null), outstanding.
     */
    public function missedRows(Builder $base, string $month): Collection
    {
        [$startDate, $endDate] = $this->monthRange($month);

        return (clone $base)
            ->with(['division:id,name', 'waterMeters:id,customer_id,meter_number,status'])
            ->whereDoesntHave('meterReadings', fn ($q) => $q->whereBetween('meter_readings.reading_date', [$startDate, $endDate]))
            ->addSelect([
                'outstanding' => Bill::query()
                    ->selectRaw('COALESCE(SUM(bills.balance_amount), 0)')
                    ->whereColumn('bills.customer_id', 'customers.id')
                    ->whereIn('bills.status', self::OUTSTANDING_STATUSES),
                'last_reading_date' => MeterReading::query()
                    ->select('meter_readings.reading_date')
                    ->join('water_meters', 'water_meters.id', '=', 'meter_readings.water_meter_id')
                    ->whereColumn('water_meters.customer_id', 'customers.id')
                    ->where('meter_readings.reading_date', '<', $startDate)
                    ->orderByDesc('meter_readings.reading_date')
                    ->limit(1),
            ])
            ->orderBy('customers.account_number')
            ->get()
            ->map(function (Customer $c) {
                $meter = $c->waterMeters->firstWhere('status', 'active') ?? $c->waterMeters->first();

                return [
                    'id' => $c->id,
                    'ref' => $c->reference_number ?: $c->account_number,
                    'account' => $c->account_number,
                    'name' => $c->full_name,
                    'division_id' => $c->division_id,
                    'division' => $c->division?->name,
                    'phone' => $c->phone ?: ($c->phone_two ?: ''),
                    'address' => trim(implode(', ', array_filter([$c->address, $c->city]))),
                    'meter_id' => $meter?->id,
                    'meter' => $meter?->meter_number,
                    'last_reading_date' => $c->last_reading_date ? Carbon::parse($c->last_reading_date)->toDateString() : null,
                    'outstanding' => (float) $c->outstanding,
                ];
            });
    }

    /**
     * First and last date of a Y-m month.
     *
     * @return array{0: string, 1: string}
     */
    public function monthRange(string $month): array
    {
        $start = Carbon::createFromFormat('!Y-m', $month)->startOfMonth();

        return [$start->toDateString(), $start->copy()->endOfMonth()->toDateString()];
    }
}

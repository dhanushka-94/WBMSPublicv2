<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\ConnectionEvent;
use App\Models\Division;
use App\Models\CustomerType;
use App\Models\Guarantor;
use App\Models\WaterMeter;
use App\Models\Bill;
use App\Models\MeterReading;
use App\Models\WalletEntry;
use App\Services\NotifyLkSmsService;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class CustomerController extends Controller
{
    use LogsActivity;
    /**
     * Display a listing of the customers.
     */
    public function index(Request $request): View
    {
        $query = Customer::query();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('account_number', 'like', "%{$search}%")
                  ->orWhere('reference_number', 'like', "%{$search}%")
                  ->orWhere('first_name', 'like', "%{$search}%")
                  ->orWhere('last_name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('phone_two', 'like', "%{$search}%")
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('epf_number', 'like', "%{$search}%")
                  ->orWhere('meter_number', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhereHas('waterMeters', function ($meter) use ($search) {
                      $meter->where('meter_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('customer_type_id')) {
            $query->where('customer_type_id', $request->input('customer_type_id'));
        }

        if ($request->filled('division_id')) {
            $query->where('division_id', $request->input('division_id'));
        }

        if ($from = $this->filterDate($request->input('connected_from'))) {
            $query->whereDate('connection_date', '>=', $from);
        }

        if ($to = $this->filterDate($request->input('connected_to'))) {
            $query->whereDate('connection_date', '<=', $to);
        }

        if ($request->input('meter') === 'assigned') {
            $query->whereHas('waterMeters');
        } elseif ($request->input('meter') === 'unassigned') {
            $query->whereDoesntHave('waterMeters');
        }

        if ($request->input('phone') === 'has') {
            $query->where(function ($q) {
                $q->where(function ($phone) {
                    $phone->whereNotNull('phone')->where('phone', '!=', '');
                })->orWhere(function ($phone) {
                    $phone->whereNotNull('phone_two')->where('phone_two', '!=', '');
                });
            });
        } elseif ($request->input('phone') === 'missing') {
            $query->where(function ($q) {
                $q->whereNull('phone')->orWhere('phone', '');
            })->where(function ($q) {
                $q->whereNull('phone_two')->orWhere('phone_two', '');
            });
        }

        if ($request->input('wallet') === 'credit') {
            $query->where('wallet_balance', '>', 0);
        } elseif ($request->input('wallet') === 'zero') {
            $query->where(function ($q) {
                $q->whereNull('wallet_balance')->orWhere('wallet_balance', '<=', 0);
            });
        }

        if ($request->input('balance') === 'due') {
            $query->whereHas('bills', function ($bill) {
                $bill->where('balance_amount', '>', 0)->whereNotIn('status', ['paid', 'cancelled']);
            });
        } elseif ($request->input('balance') === 'clear') {
            $query->whereDoesntHave('bills', function ($bill) {
                $bill->where('balance_amount', '>', 0)->whereNotIn('status', ['paid', 'cancelled']);
            });
        }

        $statusCounts = (clone $query)
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $customers = $query->with(['waterMeters', 'customerType', 'division'])
            ->orderBy('created_at', 'desc')
            ->paginate(25)
            ->withQueryString();

        $customerTypes = CustomerType::active()->orderBy('name')->get();
        $divisions = Division::active()->orderBy('name')->get();

        return view('customers.index', compact('customers', 'customerTypes', 'divisions', 'statusCounts'));
    }

    private function filterDate(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : null;
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): View
    {
        $divisions = Division::active()->orderBy('name')->get();
        $customerTypes = CustomerType::active()->orderBy('name')->get();
        $guarantors = Guarantor::active()->orderBy('first_name')->get();
        return view('customers.create', compact('divisions', 'customerTypes', 'guarantors'));
    }

    /**
     * Store a newly created customer in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            // 'account_number' => 'required|string|unique:customers,account_number|max:50', // Removed - auto-generated
            'title' => 'required|in:Mr,Mrs,Miss,Ms,Dr', // Required
            'gender' => 'nullable|in:male,female',
            'first_name' => 'required|string|max:255', // Required
            'last_name' => 'nullable|string|max:255', // Optional
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:1024|dimensions:ratio=1/1',
            'email' => 'nullable|email|max:255',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s\-()]*$/'],
            'phone_two' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s\-()]*$/'],
            'nic' => 'nullable|string|unique:customers,nic|max:12',
            'epf_number' => 'nullable|string|unique:customers,epf_number|max:20',
            'address' => 'nullable|string', // Optional
            'city' => 'nullable|string|max:255', // Optional
            'postal_code' => 'nullable|string|max:10',
            'customer_type_id' => 'required|exists:customer_types,id', // Required
            'division_id' => 'required|exists:divisions,id', // Required
            'guarantor_id' => 'nullable|exists:guarantors,id',
            'connection_date' => 'nullable|date',
            'deposit_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            // Billing settings
            'billing_day' => 'nullable|integer|min:1|max:31',
            'auto_billing_enabled' => 'boolean',
            // Meter assignment
            'water_meter_id' => [
                'nullable',
                'exists:water_meters,id',
                function ($attribute, $value, $fail) {
                    if ($value) {
                        $meter = \App\Models\WaterMeter::find($value);
                        if ($meter && $meter->customer_id) {
                            $fail('This meter is already assigned to another customer.');
                        }
                    }
                }
            ]
        ]);

        $validated = $this->normalizeCustomerPayload($validated);

        try {
            DB::beginTransaction();

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            $validated['profile_photo'] = $request->file('profile_photo')->store('customer-photos', 'public');
        }

        // Set default billing settings if not provided
        if (!isset($validated['billing_day'])) {
            $validated['billing_day'] = 1; // Default to 1st of month
        }
        
        if (!isset($validated['auto_billing_enabled'])) {
            $validated['auto_billing_enabled'] = true; // Default to enabled
        }

            // Remove water_meter_id from validated data as it's not a customer field
            $waterMeterId = $validated['water_meter_id'] ?? null;
            unset($validated['water_meter_id']);

        $customer = Customer::create($validated);

            // Assign water meter if selected
            if ($waterMeterId) {
                $waterMeter = \App\Models\WaterMeter::find($waterMeterId);
                if ($waterMeter && !$waterMeter->customer_id) {
                    $waterMeter->update(['customer_id' => $customer->id]);
                    
                    // Log meter assignment activity
                    $this->logActivity('assign_meter', "Assigned water meter {$waterMeter->meter_number} to customer {$customer->full_name}", $customer, [
                        'meter_id' => $waterMeter->id,
                        'meter_number' => $waterMeter->meter_number
                    ]);
                }
            }

        // Log the customer creation activity
        $this->logModelCreated($customer);

            DB::commit();

        return redirect()->route('customers.show', $customer)
                ->with('success', 'Customer created successfully.' . ($waterMeterId ? ' Water meter has been assigned.' : ''));
                
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating customer: ' . $e->getMessage());
            return back()->with('error', 'Failed to create customer. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified customer.
     */
    public function show(Request $request, Customer $customer): View
    {
        $customer->load([
            'waterMeters',
            'customerType',
            'division',
            'guarantor',
            'connectionEvents.user',
        ]);

        $this->logActivity('view', "Viewed customer profile for {$customer->full_name}", $customer);

        $activeMeters = $customer->waterMeters()->active()->get();
        $outstandingBalance = $customer->getOutstandingBalance();
        $lastBill = $customer->getLastBill();
        $currentReading = $customer->getCurrentReading();
        $openingBills = $customer->bills()
            ->orderBy('bill_date')
            ->orderBy('id')
            ->get()
            ->filter(fn (Bill $bill) => $bill->isOpeningBalance())
            ->values();
        $startingMeters = $customer->waterMeters;
        $startingInitialReading = $startingMeters->count() === 1
            ? (float) $startingMeters->first()->initial_reading
            : null;
        $startingOpeningOutstanding = round((float) $openingBills->sum('total_amount'), 2);
        $startingOpeningRemaining = round((float) $openingBills->sum('balance_amount'), 2);

        $historyFilter = strtolower(trim((string) $request->input('history', 'all')));
        if (! in_array($historyFilter, ['all', 'reading', 'bill', 'payment', 'wallet', 'connection'], true)) {
            $historyFilter = 'all';
        }
        $historyYear = (int) $request->input('history_year', 0);
        $historyMonth = (int) $request->input('history_month', 0);
        $historyFrom = (string) $request->input('history_from', '');
        $historyTo = (string) $request->input('history_to', '');

        // Quick year / month selectors set the date range (unless a custom from–to is already used without them).
        if ($historyYear >= 2000 && $historyYear <= 2100) {
            if ($historyMonth >= 1 && $historyMonth <= 12) {
                $monthStart = Carbon::create($historyYear, $historyMonth, 1)->startOfDay();
                $historyFrom = $monthStart->toDateString();
                $historyTo = $monthStart->copy()->endOfMonth()->toDateString();
            } else {
                $historyMonth = 0;
                $historyFrom = Carbon::create($historyYear, 1, 1)->toDateString();
                $historyTo = Carbon::create($historyYear, 12, 31)->toDateString();
            }
        } else {
            $historyYear = 0;
            $historyMonth = 0;
        }

        $historyFilters = [
            'history' => $historyFilter,
            'history_q' => trim((string) $request->input('history_q', '')),
            'history_year' => $historyYear,
            'history_month' => $historyMonth,
            'history_from' => $historyFrom,
            'history_to' => $historyTo,
        ];
        $historyYearOptions = range(
            max(2020, (int) optional($customer->connection_date)->year ?: (int) now()->year - 5),
            (int) now()->year
        );
        $historyMonthNames = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun',
            7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec',
        ];
        $historyThisMonth = ['year' => (int) now()->year, 'month' => (int) now()->month];
        $historyLastMonthDate = now()->subMonthNoOverflow();
        $historyLastMonth = [
            'year' => (int) $historyLastMonthDate->year,
            'month' => (int) $historyLastMonthDate->month,
        ];
        $historyItems = $this->customerHistory(
            $customer,
            $historyFilters,
            max(1, (int) $request->input('history_page', 1))
        );

        $tool = strtolower(trim((string) $request->input('tool', 'pay')));
        if (! in_array($tool, ['pay', 'wallet', 'trends', 'account'], true)) {
            $tool = 'pay';
        }

        $chartYear = Carbon::now()->year;
        $yearChart = $this->currentYearMonths($customer, $chartYear);
        $metersWithGps = $activeMeters->filter(fn ($meter) => $meter->hasLocation())->values();
        $mapsKey = \App\Models\SystemConfiguration::googleMapsKey();

        $openBills = $customer->bills()
            ->where('balance_amount', '>', 0)
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get(['id', 'bill_number', 'balance_amount', 'due_date', 'status']);

        $walletEntries = $customer->walletEntries()
            ->with(['user:id,name', 'payment:id,receipt_number', 'bill:id,bill_number'])
            ->orderByDesc('id')
            ->limit(15)
            ->get();
        $walletEntryCount = $customer->walletEntries()->count();

        $deleteChallengeA = random_int(3, 12);
        $deleteChallengeB = random_int(3, 12);
        session(['customer_delete_challenge_'.$customer->id => $deleteChallengeA + $deleteChallengeB]);

        return view('customers.show', compact(
            'walletEntries',
            'walletEntryCount',
            'customer',
            'activeMeters',
            'metersWithGps',
            'mapsKey',
            'outstandingBalance',
            'lastBill',
            'currentReading',
            'startingMeters',
            'startingInitialReading',
            'startingOpeningOutstanding',
            'startingOpeningRemaining',
            'openingBills',
            'historyFilter',
            'historyFilters',
            'historyYearOptions',
            'historyMonthNames',
            'historyThisMonth',
            'historyLastMonth',
            'historyItems',
            'tool',
            'chartYear',
            'yearChart',
            'openBills',
            'deleteChallengeA',
            'deleteChallengeB'
        ));
    }

    /**
     * One chronological customer file: readings, bills, payments, wallet, connection.
     */
    private function customerHistory(Customer $customer, array $filters, int $page, int $perPage = 25): LengthAwarePaginator
    {
        $filter = $filters['history'] ?? 'all';
        $queryText = strtolower(trim((string) ($filters['history_q'] ?? '')));
        $from = trim((string) ($filters['history_from'] ?? ''));
        $to = trim((string) ($filters['history_to'] ?? ''));
        $fromAt = $from !== '' ? Carbon::parse($from)->startOfDay() : null;
        $toAt = $to !== '' ? Carbon::parse($to)->endOfDay() : null;

        $items = collect();
        $meterIds = $customer->waterMeters()->pluck('id');

        if (in_array($filter, ['all', 'reading'], true) && $meterIds->isNotEmpty()) {
            MeterReading::query()
                ->whereIn('water_meter_id', $meterIds)
                ->with(['waterMeter:id,meter_number', 'bill:id,bill_number'])
                ->orderByDesc('reading_date')
                ->orderByDesc('id')
                ->limit(400)
                ->get()
                ->each(function (MeterReading $reading) use ($items) {
                    $at = $reading->reading_date
                        ? Carbon::parse($reading->reading_date)->startOfDay()
                        : ($reading->created_at ?? now());
                    $items->push([
                        'type' => 'reading',
                        'at' => $at,
                        'title' => 'Meter reading',
                        'detail' => trim(($reading->waterMeter->meter_number ?? 'Meter')
                            .' · '.number_format((float) $reading->previous_reading, 0)
                            .' → '.number_format((float) $reading->current_reading, 0)
                            .' ('.number_format((float) $reading->consumption, 0).' units)'
                            .($reading->bill ? ' · bill '.$reading->bill->bill_number : '')),
                        'amount' => null,
                        'units' => (float) $reading->consumption,
                        'url' => $reading->bill ? route('bills.show', $reading->bill) : null,
                        'sort' => $at->timestamp * 1000 + $reading->id,
                    ]);
                });
        }

        if (in_array($filter, ['all', 'bill'], true)) {
            $customer->bills()
                ->orderByDesc('bill_date')
                ->orderByDesc('id')
                ->limit(400)
                ->get()
                ->each(function (Bill $bill) use ($items) {
                    $at = $bill->bill_date
                        ? Carbon::parse($bill->bill_date)->startOfDay()
                        : ($bill->created_at ?? now());
                    $label = $bill->isOpeningBalance() ? 'Opening balance' : 'Bill';
                    $items->push([
                        'type' => 'bill',
                        'at' => $at,
                        'title' => $label.' '.$bill->bill_number,
                        'detail' => ucfirst((string) $bill->status)
                            .(abs((float) $bill->consumption) > 0.00001
                                ? ' · '.number_format((float) $bill->consumption, 0).' units'
                                : '')
                            .' · balance Rs. '.number_format((float) $bill->balance_amount, 2),
                        'amount' => (float) $bill->total_amount,
                        'units' => null,
                        'url' => route('bills.show', $bill),
                        'sort' => $at->timestamp * 1000 + $bill->id,
                    ]);
                });
        }

        if (in_array($filter, ['all', 'payment'], true)) {
            $customer->payments()
                ->with(['bill:id,bill_number'])
                ->orderByDesc('paid_on')
                ->orderByDesc('id')
                ->limit(400)
                ->get()
                ->each(function ($payment) use ($items) {
                    $at = $payment->paid_on
                        ? Carbon::parse($payment->paid_on)
                        : ($payment->created_at ?? now());
                    $items->push([
                        'type' => 'payment',
                        'at' => $at,
                        'title' => 'Payment '.$payment->receipt_number,
                        'detail' => ucfirst(str_replace('_', ' ', (string) $payment->payment_method))
                            .($payment->bill ? ' · '.$payment->bill->bill_number : ''),
                        'amount' => (float) $payment->amount,
                        'units' => null,
                        'url' => route('payments.receipt', $payment),
                        'sort' => $at->timestamp * 1000 + $payment->id,
                    ]);
                });
        }

        if (in_array($filter, ['all', 'wallet'], true)) {
            $customer->walletEntries()
                ->with(['payment:id,receipt_number', 'bill:id,bill_number'])
                ->orderByDesc('id')
                ->limit(400)
                ->get()
                ->each(function (WalletEntry $entry) use ($items) {
                    $at = $entry->created_at ?? now();
                    $ref = $entry->payment
                        ? 'Receipt '.$entry->payment->receipt_number
                        : ($entry->bill ? 'Bill '.$entry->bill->bill_number : ($entry->notes ?: ''));
                    $items->push([
                        'type' => 'wallet',
                        'at' => $at,
                        'title' => $entry->reason_label,
                        'detail' => $ref,
                        'amount' => (float) $entry->amount,
                        'units' => null,
                        'url' => $entry->payment ? route('payments.receipt', $entry->payment) : ($entry->bill ? route('bills.show', $entry->bill) : null),
                        'sort' => $at->timestamp * 1000 + $entry->id,
                    ]);
                });
        }

        if (in_array($filter, ['all', 'connection'], true)) {
            $customer->connectionEvents
                ->sortByDesc(fn (ConnectionEvent $event) => optional($event->event_date)->timestamp ?? $event->id)
                ->take(200)
                ->each(function (ConnectionEvent $event) use ($items) {
                    $at = $event->event_date
                        ? Carbon::parse($event->event_date)->startOfDay()
                        : ($event->created_at ?? now());
                    $items->push([
                        'type' => 'connection',
                        'at' => $at,
                        'title' => ucfirst((string) $event->action),
                        'detail' => trim(($event->reason ?: '')
                            .($event->user?->name ? ' · '.$event->user->name : '')),
                        'amount' => null,
                        'units' => null,
                        'url' => null,
                        'sort' => $at->timestamp * 1000 + $event->id,
                    ]);
                });
        }

        $sorted = $items->sortByDesc('sort')->values();

        if ($fromAt || $toAt) {
            $sorted = $sorted->filter(function (array $item) use ($fromAt, $toAt) {
                $at = $item['at'];
                if ($fromAt && $at->lt($fromAt)) {
                    return false;
                }
                if ($toAt && $at->gt($toAt)) {
                    return false;
                }

                return true;
            })->values();
        }

        if ($queryText !== '') {
            $sorted = $sorted->filter(function (array $item) use ($queryText) {
                $haystack = strtolower(trim(
                    ($item['title'] ?? '').' '.($item['detail'] ?? '').' '.($item['type'] ?? '')
                ));

                return str_contains($haystack, $queryText);
            })->values();
        }

        $total = $sorted->count();
        $pageItems = $sorted->forPage($page, $perPage)->values();

        return (new LengthAwarePaginator(
            $pageItems,
            $total,
            $perPage,
            $page,
            [
                'path' => route('customers.show', $customer),
                'pageName' => 'history_page',
            ]
        ))->appends(request()->except('history_page'));
    }

    /**
     * This customer's billed, collected, draft, and usage figures for each month of a year.
     */
    private function currentYearMonths(Customer $customer, int $year): array
    {
        $start = Carbon::create($year, 1, 1)->startOfDay();
        $end = Carbon::create($year, 12, 31)->endOfDay();
        $months = [];

        for ($month = 1; $month <= 12; $month++) {
            $months[$month] = [
                'label' => Carbon::create($year, $month, 1)->format('M'),
                'billed' => 0.0,
                'collected' => 0.0,
                'overpaid' => 0.0,
                'paid' => 0.0,
                'draft' => 0.0,
                'units' => 0.0,
                'readings' => 0,
                'bills' => 0,
            ];
        }

        $billRows = $customer->bills()
            ->whereBetween('bill_date', [$start->toDateString(), $end->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->selectRaw('MONTH(bill_date) as month_number')
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN total_amount ELSE 0 END) as draft_amount")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 0 ELSE total_amount END) as billed_amount")
            ->selectRaw("SUM(CASE WHEN status = 'draft' THEN 0 ELSE 1 END) as bill_count")
            ->groupByRaw('MONTH(bill_date)')
            ->get();

        foreach ($billRows as $row) {
            $month = (int) $row->month_number;
            $months[$month]['draft'] = round((float) $row->draft_amount, 2);
            $months[$month]['billed'] = round((float) $row->billed_amount, 2);
            $months[$month]['bills'] = (int) $row->bill_count;
        }

        $paymentRows = $customer->payments()
            ->whereBetween('paid_on', [$start->toDateString(), $end->toDateString()])
            ->selectRaw('MONTH(paid_on) as month_number, SUM(amount) as collected')
            ->groupByRaw('MONTH(paid_on)')
            ->get();

        foreach ($paymentRows as $row) {
            $months[(int) $row->month_number]['collected'] = round((float) $row->collected, 2);
        }

        $overpayRows = WalletEntry::query()
            ->where('customer_id', $customer->id)
            ->livingOverpayments()
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('MONTH(created_at) as month_number, SUM(amount) as overpaid')
            ->groupByRaw('MONTH(created_at)')
            ->get();

        foreach ($overpayRows as $row) {
            $months[(int) $row->month_number]['overpaid'] = round((float) $row->overpaid, 2);
        }

        foreach ($months as $monthNumber => $month) {
            $months[$monthNumber]['paid'] = round($month['collected'] + $month['overpaid'], 2);
        }

        $readingRows = MeterReading::query()
            ->whereIn('water_meter_id', $customer->waterMeters()->select('id'))
            ->whereBetween('reading_date', [$start, $end])
            ->selectRaw('MONTH(reading_date) as month_number, SUM(consumption) as units, COUNT(*) as readings')
            ->groupByRaw('MONTH(reading_date)')
            ->get();

        foreach ($readingRows as $row) {
            $months[(int) $row->month_number]['units'] = round((float) $row->units, 2);
            $months[(int) $row->month_number]['readings'] = (int) $row->readings;
        }

        return array_values($months);
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(Customer $customer): View
    {
        $divisions = Division::active()->orderBy('name')->get();
        $customerTypes = CustomerType::active()->orderBy('name')->get();
        $guarantors = Guarantor::active()->orderBy('first_name')->get();
        return view('customers.edit', compact('customer', 'divisions', 'customerTypes', 'guarantors'));
    }

    /**
     * Update the specified customer in storage.
     */
    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            // Account number should not be changeable after creation
            'reference_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->ignore($customer->id)
            ],
            'meter_number' => [
                'nullable',
                'string',
                'max:50',
                Rule::unique('customers')->ignore($customer->id)
            ],
            'title' => 'required|in:Mr,Mrs,Miss,Ms,Dr', // Required
            'gender' => 'nullable|in:male,female',
            'first_name' => 'required|string|max:255', // Required
            'last_name' => 'nullable|string|max:255', // Optional
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg|max:1024|dimensions:ratio=1/1',
            'email' => 'nullable|email|max:255',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s\-()]*$/'],
            'phone_two' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s\-()]*$/'],
            'nic' => [
                'nullable',
                'string',
                'max:12',
                Rule::unique('customers')->ignore($customer->id)
            ],
            'epf_number' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('customers')->ignore($customer->id)
            ],
            'address' => 'nullable|string', // Optional
            'city' => 'nullable|string|max:255', // Optional
            'postal_code' => 'nullable|string|max:10',
            'status' => 'required|in:active,inactive,suspended,disconnected',
            'customer_type_id' => 'required|exists:customer_types,id', // Required
            'division_id' => 'required|exists:divisions,id', // Required
            'guarantor_id' => 'nullable|exists:guarantors,id',
            'connection_date' => 'nullable|date',
            'deposit_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            // Billing settings
            'billing_day' => 'nullable|integer|min:1|max:31',
            'auto_billing_enabled' => 'boolean'
        ]);

        $validated = $this->normalizeCustomerPayload($validated);

        // Handle profile photo upload
        if ($request->hasFile('profile_photo')) {
            // Delete old photo if exists
            if ($customer->profile_photo) {
                Storage::disk('public')->delete($customer->profile_photo);
            }
            $validated['profile_photo'] = $request->file('profile_photo')->store('customer-photos', 'public');
        }

        // Capture old values for activity logging
        $oldValues = $customer->getOriginal();

        $customer->update($validated);

        // Log the customer update activity
        $this->logModelUpdated($customer, $oldValues);

        $message = 'Customer updated successfully.';

        // A receipt issued while the number was missing never produced an SMS. Point the user at the
        // Payments page, where each receipt has a "Send SMS" button.
        $phoneChanged = (string) ($oldValues['phone'] ?? '') !== (string) $customer->phone;
        if ($phoneChanged && app(NotifyLkSmsService::class)->hasValidPhone((string) $customer->phone)) {
            $unsent = $customer->payments()
                ->where('payment_method', '!=', 'wallet')
                ->whereDoesntHave('receiptSms', fn ($query) => $query->where('status', 'sent'))
                ->count();

            if ($unsent > 0) {
                $message .= ' '.$unsent.' payment receipt'.($unsent === 1 ? '' : 's').' for this customer '
                    .($unsent === 1 ? 'has' : 'have').' no SMS sent yet. Press "Send SMS" next to it in the Payments list below.';
            }
        }

        return redirect()->route('customers.show', $customer)
            ->with('success', $message);
    }

    /**
     * Remove the specified customer from storage.
     */
    public function destroy(Request $request, Customer $customer): RedirectResponse
    {
        $challengeKey = 'customer_delete_challenge_'.$customer->id;
        $expected = (int) session($challengeKey);
        $answer = (int) $request->input('delete_confirm_answer', -1);

        if ($expected < 1 || $answer !== $expected) {
            return back()->with('error', 'Delete cancelled — solve the math check correctly to confirm.');
        }

        session()->forget($challengeKey);

        // Check if customer has active meters or unpaid bills
        if (!auth()->user()?->isSuperAdmin()) {
            if ($customer->waterMeters()->active()->exists()) {
                return back()->with('error', 'Cannot delete customer with active water meters.');
            }

            if ($customer->getOutstandingBalance() > 0) {
                return back()->with('error', 'Cannot delete customer with outstanding bills.');
            }
        }

        // Log the customer deletion activity before deletion
        $this->logModelDeleted($customer);

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    public function disconnect(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'event_date' => 'required|date',
            'reason' => 'required|string|max:500',
        ]);

        $customer->update(['status' => 'disconnected']);
        ConnectionEvent::create([
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'action' => 'disconnected',
            'event_date' => $validated['event_date'],
            'reason' => $validated['reason'],
        ]);

        try {
            app(\App\Services\SmsNotificationService::class)
                ->sendServiceDisconnectionWarning(
                    $customer,
                    $customer->getOutstandingBalance(),
                    null,
                    \Carbon\Carbon::parse($validated['event_date'])
                );
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Customer disconnected.');
    }

    public function reconnect(Request $request, Customer $customer): RedirectResponse
    {
        $validated = $request->validate([
            'event_date' => 'required|date',
            'reason' => 'required|string|max:500',
        ]);

        $customer->update(['status' => 'active']);
        ConnectionEvent::create([
            'customer_id' => $customer->id,
            'user_id' => $request->user()->id,
            'action' => 'reconnected',
            'event_date' => $validated['event_date'],
            'reason' => $validated['reason'],
        ]);

        try {
            app(\App\Services\SmsNotificationService::class)->sendReconnectionNotice($customer);
        } catch (\Throwable $exception) {
            report($exception);
        }

        return back()->with('success', 'Customer reconnected.');
    }

    /**
     * Admin and Super Admin only: add credit to, or take credit off, a customer's wallet.
     * Every change is a ledger row (never an edit of old rows) with a required reason,
     * and it is not counted as cash received in any report.
     */
    public function adjustWallet(Request $request, Customer $customer): RedirectResponse
    {
        abort_unless(in_array($request->user()?->role, ['admin', 'super_admin'], true), 403, 'Only an Admin or Super Admin can change a wallet.');

        $validated = $request->validateWithBag('wallet', [
            'type' => ['required', Rule::in(['add', 'deduct'])],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:10000000'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ], [
            'type.required' => 'Choose whether to add or deduct.',
            'amount.min' => 'Enter an amount of at least Rs. 0.01.',
            'reason.required' => 'Enter a reason. It is kept in the wallet history and the activity log.',
            'reason.min' => 'Enter a reason of at least 3 characters.',
        ]);

        $amount = round((float) $validated['amount'], 2);
        $reason = trim($validated['reason']);
        $isAdd = $validated['type'] === 'add';
        $user = $request->user();

        $result = DB::transaction(function () use ($customer, $amount, $reason, $isAdd, $user) {
            $locked = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $before = round((float) $locked->wallet_balance, 2);

            if (!$isAdd && $amount > $before + 0.001) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'amount' => 'The wallet has only Rs. '.number_format($before, 2).'. You cannot deduct Rs. '.number_format($amount, 2).'.',
                ])->errorBag('wallet');
            }

            $signed = $isAdd ? $amount : -$amount;
            $after = round($before + $signed, 2);

            WalletEntry::create([
                'customer_id' => $locked->id,
                'bill_id' => null,
                'payment_id' => null,
                'user_id' => $user->id,
                'amount' => $signed,
                'reason' => $isAdd ? 'adjustment_add' : 'adjustment_deduct',
                'notes' => $reason,
            ]);

            $locked->wallet_balance = $after;
            $locked->save();

            return ['before' => $before, 'after' => $after, 'customer' => $locked];
        });

        $this->logActivity(
            'wallet_adjusted',
            sprintf(
                '%s %s Rs.%s %s wallet of %s. Reason: %s. Balance Rs.%s -> Rs.%s.',
                $user->name,
                $isAdd ? 'added' : 'deducted',
                number_format($amount, 2),
                $isAdd ? 'to the' : 'from the',
                $customer->getLogName(),
                $reason,
                number_format($result['before'], 2),
                number_format($result['after'], 2)
            ),
            $customer,
            [
                'type' => $isAdd ? 'add' : 'deduct',
                'amount' => $amount,
                'reason' => $reason,
                'wallet_before' => $result['before'],
                'wallet_after' => $result['after'],
            ]
        );

        return redirect(route('customers.show', $customer).'#wallet')->with(
            'success',
            sprintf(
                'Wallet updated: Rs. %s %s. New balance Rs. %s.',
                number_format($amount, 2),
                $isAdd ? 'added' : 'deducted',
                number_format($result['after'], 2)
            )
        );
    }

    /**
     * Display customer's water meters.
     */
    public function meters(Customer $customer): View
    {
        $meters = $customer->waterMeters()
            ->with(['meterReadings' => function ($query) {
                $query->latest('reading_date')->limit(3);
            }])
            ->get();

        return view('customers.meters', compact('customer', 'meters'));
    }

    /**
     * Display customer's bills.
     */
    public function bills(Customer $customer): View
    {
        $bills = $customer->bills()
            ->with(['waterMeter', 'meterReading'])
            ->orderBy('bill_date', 'desc')
            ->paginate(25);

        $totalOutstanding = $customer->getOutstandingBalance();
        
        return view('customers.bills', compact('customer', 'bills', 'totalOutstanding'));
    }

    /**
     * Normalize optional customer fields for MySQL NOT NULL / nullable columns.
     */
    private function normalizeCustomerPayload(array $validated): array
    {
        // These columns allow NULL — empty form values become null
        foreach (['phone', 'phone_two', 'email', 'nic', 'epf_number', 'postal_code', 'notes', 'reference_number', 'meter_number'] as $nullableField) {
            if (! array_key_exists($nullableField, $validated)) {
                continue;
            }
            $value = is_string($validated[$nullableField]) ? trim($validated[$nullableField]) : $validated[$nullableField];
            $validated[$nullableField] = $value === '' || $value === null ? null : $value;
        }

        // These columns are NOT NULL — empty form values must be empty string, not null
        foreach (['last_name', 'address', 'city'] as $requiredStringField) {
            if (! array_key_exists($requiredStringField, $validated)) {
                continue;
            }
            $value = is_string($validated[$requiredStringField]) ? trim($validated[$requiredStringField]) : $validated[$requiredStringField];
            $validated[$requiredStringField] = $value === null ? '' : $value;
        }

        return $validated;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\Customer;
use App\Models\Division;
use App\Models\WaterMeter;
use App\Models\MeterReading;
use App\Models\Rate;
use App\Services\BillPaymentService;
use App\Services\BillReadingChainService;
use App\Services\SmsNotificationService;
use App\Traits\LogsActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Barryvdh\DomPDF\Facade\Pdf;

class BillController extends Controller
{
    use LogsActivity;

    /**
     * Send or resend a bill SMS (new bill, due reminder or overdue alert) by hand, for example once
     * the customer's mobile number has been added or corrected.
     */
    public function sendSms(Request $request, Bill $bill, SmsNotificationService $sms): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:'.implode(',', array_keys(SmsNotificationService::BILL_SMS_TYPES)),
        ]);

        $again = $request->boolean('again');
        $result = $sms->sendBillSms($bill, $validated['type'], $again);

        try {
            $this->logActivity(
                'bill_sms',
                ($result['success'] ? 'Sent' : 'Could not send').' '.SmsNotificationService::BILL_SMS_TYPES[$validated['type']]['label']
                    .' for bill '.$bill->bill_number.($again ? ' (send again)' : '').': '.$result['message'],
                $bill,
                [
                    'bill_number' => $bill->bill_number,
                    'type' => $validated['type'],
                    'success' => (bool) $result['success'],
                    'send_again' => $again,
                    'message' => $result['message'],
                ]
            );
        } catch (\Throwable $exception) {
            report($exception);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => (bool) $result['success'],
                'message' => $result['message'],
                'already_sent' => (bool) ($result['already_sent'] ?? false),
                'no_phone' => (bool) ($result['no_phone'] ?? false),
            ]);
        }

        return back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Display a listing of bills with advanced filtering and search.
     */
    public function index(Request $request): View
    {
        $query = Bill::with(['customer', 'waterMeter', 'meterReading', 'smsNotifications']);

        // Search functionality
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('bill_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($customerQuery) use ($search) {
                      $customerQuery->where('first_name', 'like', "%{$search}%")
                                  ->orWhere('last_name', 'like', "%{$search}%")
                                  ->orWhere('account_number', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Date range filter
        if ($request->filled('date_from')) {
            $query->whereDate('bill_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('bill_date', '<=', $request->date_to);
        }

        // Customer filter
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        // Amount range filter
        if ($request->filled('amount_from')) {
            $query->where('total_amount', '>=', $request->amount_from);
        }
        if ($request->filled('amount_to')) {
            $query->where('total_amount', '<=', $request->amount_to);
        }

        $bills = $query->latest('bill_date')->paginate(25);

        // Statistics
        $totalBills = Bill::count();
        $paidBills = Bill::paid()->count();
        $overdueBills = Bill::overdue()->count();
        $totalRevenue = Bill::paid()->sum('total_amount');
        $outstandingAmount = Bill::unpaid()->sum('balance_amount');
        $monthlyRevenue = Bill::paid()
            ->whereMonth('bill_date', Carbon::now()->month)
            ->whereYear('bill_date', Carbon::now()->year)
            ->sum('total_amount');

        $customers = Customer::active()->orderBy('first_name')->get();
        $divisions = Division::active()->orderBy('name')->get();

        return view('bills.index', compact(
            'bills',
            'totalBills',
            'paidBills',
            'overdueBills',
            'totalRevenue',
            'outstandingAmount',
            'monthlyRevenue',
            'customers',
            'divisions'
        ));
    }

    /**
     * Show the form for creating a new bill.
     */
    public function create(): View
    {
        $customers = Customer::active()->with('waterMeters')->orderBy('first_name')->get();
        $waterMeters = WaterMeter::active()->with('customer')->orderBy('meter_number')->get();
        
        return view('bills.create', compact('customers', 'waterMeters'));
    }

    public function quote(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'consumption' => 'required|numeric|min:0',
            'bill_date' => 'nullable|date',
        ]);

        $customer = Customer::findOrFail($validated['customer_id']);
        $charges = Rate::calculateCharges(
            $customer->billingCategory(),
            (float) $validated['consumption'],
            $validated['bill_date'] ?? null
        );

        return response()->json($charges);
    }

    /**
     * Store a newly created bill in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'water_meter_id' => 'required|exists:water_meters,id',
            'bill_date' => 'required|date',
            'billing_period_from' => 'required|date',
            'billing_period_to' => 'required|date|after:billing_period_from',
            'previous_reading' => 'required|numeric|min:0',
            'current_reading' => 'required|numeric|min:0',
            'service_charges' => 'nullable|numeric|min:0',
            'damage_charges' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'adjustments' => 'nullable|numeric',
            'notes' => 'nullable|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            // Calculate consumption
            $consumption = max(0, $request->current_reading - $request->previous_reading);

            // Get customer and calculate charges
            $customer = Customer::findOrFail($request->customer_id);
            $customerType = $customer->billingCategory();
            $charges = Rate::calculateCharges($customerType, $consumption, $request->bill_date);
            $dueDate = Bill::dueDateFrom($request->bill_date);

            // Create the bill
            $bill = Bill::create([
                'customer_id' => $request->customer_id,
                'water_meter_id' => $request->water_meter_id,
                'bill_date' => $request->bill_date,
                'due_date' => $dueDate,
                'billing_period_from' => $request->billing_period_from,
                'billing_period_to' => $request->billing_period_to,
                'previous_reading' => $request->previous_reading,
                'current_reading' => $request->current_reading,
                'consumption' => $consumption,
                'water_charges' => $charges['water_charges'],
                'fixed_charges' => $charges['fixed_charges'],
                'service_charges' => $request->service_charges ?? 0,
                'damage_charges' => $request->damage_charges ?? 0,
                'late_fees' => $request->late_fees ?? 0,
                'taxes' => $request->taxes ?? 0,
                'adjustments' => $request->adjustments ?? 0,
                'rate_breakdown' => $charges['breakdown'],
                'notes' => $request->notes,
                'status' => 'generated'
            ]);

            $walletApply = app(BillPaymentService::class)->applyWalletCredit($bill, auth()->id(), [
                'source' => 'manual_bill_wallet',
                'notes' => 'Auto-applied wallet credit when the bill was created',
                'skip_sms' => true,
            ]);

            DB::commit();

            $message = 'Bill created successfully.';
            if (($walletApply['wallet_used'] ?? 0) > 0) {
                $message .= ' Wallet used Rs. '.number_format($walletApply['wallet_used'], 2).'.';
            }

            return redirect()->route('bills.show', $bill)
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error creating bill: ' . $e->getMessage());
            return back()->with('error', 'Failed to create bill. Please try again.')
                ->withInput();
        }
    }

    /**
     * Display the specified bill.
     */
    public function show(Bill $bill): View
    {
        $bill->load(['customer', 'waterMeter', 'meterReading', 'smsNotifications', 'payments.receiver', 'payments.overpaymentEntries', 'payments.receiptSms']);
        
        return view('bills.show', compact('bill'));
    }

    /**
     * Show the form for editing the specified bill.
     */
    public function edit(Bill $bill): View
    {
        if ($bill->status === 'paid') {
            return redirect()->route('bills.show', $bill)
                ->with('error', 'Cannot edit paid bills.');
        }

        $customers = Customer::active()->with('waterMeters')->orderBy('first_name')->get();
        if ($bill->customer_id && !$customers->contains('id', $bill->customer_id)) {
            $currentCustomer = Customer::with('waterMeters')->find($bill->customer_id);
            if ($currentCustomer) {
                $customers->prepend($currentCustomer);
            }
        }

        $waterMeters = WaterMeter::active()->with('customer')->orderBy('meter_number')->get();
        if ($bill->water_meter_id && !$waterMeters->contains('id', $bill->water_meter_id)) {
            $currentMeter = WaterMeter::with('customer')->find($bill->water_meter_id);
            if ($currentMeter) {
                $waterMeters->prepend($currentMeter);
            }
        }

        return view('bills.edit', compact('bill', 'customers', 'waterMeters'));
    }

    /**
     * Update the specified bill in storage.
     */
    public function update(Request $request, Bill $bill, BillReadingChainService $chain): RedirectResponse
    {
        if ($bill->status === 'paid') {
            return redirect()->route('bills.show', $bill)
                ->with('error', 'Cannot update paid bills.');
        }

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'water_meter_id' => 'required|exists:water_meters,id',
            'bill_date' => 'required|date',
            'billing_period_from' => 'required|date',
            'billing_period_to' => 'required|date|after:billing_period_from',
            'previous_reading' => 'required|numeric|min:0',
            'current_reading' => 'required|numeric|gte:previous_reading',
            'service_charges' => 'nullable|numeric|min:0',
            'damage_charges' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'taxes' => 'nullable|numeric|min:0',
            'adjustments' => 'nullable|numeric',
            'notes' => 'nullable|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            // Calculate consumption
            $consumption = max(0, $request->current_reading - $request->previous_reading);

            // Get customer and calculate charges
            $customer = Customer::findOrFail($request->customer_id);
            $customerType = $customer->billingCategory();
            $charges = Rate::calculateCharges($customerType, $consumption, $request->bill_date);
            $dueDate = Bill::dueDateFrom($request->bill_date);

            // Update the bill
            $bill->update([
                'customer_id' => $request->customer_id,
                'water_meter_id' => $request->water_meter_id,
                'bill_date' => $request->bill_date,
                'due_date' => $dueDate,
                'billing_period_from' => $request->billing_period_from,
                'billing_period_to' => $request->billing_period_to,
                'previous_reading' => $request->previous_reading,
                'current_reading' => $request->current_reading,
                'consumption' => $consumption,
                'water_charges' => $charges['water_charges'],
                'fixed_charges' => $charges['fixed_charges'],
                'service_charges' => $request->service_charges ?? 0,
                'damage_charges' => $request->damage_charges ?? 0,
                'late_fees' => $request->late_fees ?? 0,
                'taxes' => $request->taxes ?? 0,
                'adjustments' => $request->adjustments ?? 0,
                'rate_breakdown' => $charges['breakdown'],
                'notes' => $request->notes
            ]);

            $sync = $chain->syncAfterBillUpdate($bill->fresh(), $request->user()?->id);

            DB::commit();

            $parts = ['Bill updated and the meter reading chain was synced.'];
            if ($sync['reading_synced']) {
                $parts[] = 'Linked meter reading updated.';
            }
            if ($sync['later_readings'] > 0) {
                $parts[] = $sync['later_readings'].' later reading(s) adjusted.';
            }
            if ($sync['later_bills'] > 0) {
                $parts[] = $sync['later_bills'].' later unpaid bill(s) recalculated.';
            }
            if ($sync['wallet_credited'] > 0) {
                $parts[] = 'Rs. '.number_format($sync['wallet_credited'], 2).' credited to the wallet (bill total reduced below amount paid).';
            }
            if ($sync['wallet_applied'] > 0) {
                $parts[] = 'Rs. '.number_format($sync['wallet_applied'], 2).' applied from the wallet.';
            }
            if ($sync['meter_dial'] !== null) {
                $parts[] = 'Meter dial is now '.number_format((float) $sync['meter_dial'], 0).'.';
            }

            return redirect()->route('bills.show', $bill)
                ->with('success', implode(' ', $parts));
        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            return back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error updating bill: ' . $e->getMessage());
            return back()->with('error', 'Failed to update bill. Please try again.')
                ->withInput();
        }
    }

    /**
     * Remove the specified bill from storage.
     */
    public function destroy(Bill $bill): RedirectResponse
    {
        if ($bill->status === 'paid' && !auth()->user()?->isSuperAdmin()) {
            return redirect()->route('bills.index')
                ->with('error', 'Cannot delete paid bills.');
        }

        try {
            $bill->delete();
            return redirect()->route('bills.index')
                ->with('success', 'Bill deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Error deleting bill: ' . $e->getMessage());
            return redirect()->route('bills.index')
                ->with('error', 'Failed to delete bill. Please try again.');
        }
    }

    /**
     * Generate bills for all customers for the current month.
     */
    public function generate(Request $request): RedirectResponse
    {
        try {
            DB::beginTransaction();

            $billDate = Carbon::now()->day(20); // 20th of current month
            $dueDate = Bill::dueDateFrom($billDate);
            $billingPeriodFrom = $billDate->copy()->startOfMonth();
            $billingPeriodTo = $billDate->copy()->endOfMonth();

            $generatedCount = 0;
            $skippedCount = 0;

            // Get all active customers with their active water meters
            $customers = Customer::active()
                ->with(['waterMeters' => function ($query) {
                    $query->where('status', 'active');
                }])
                ->get();

            foreach ($customers as $customer) {
                foreach ($customer->waterMeters as $meter) {
                    // Check if bill already exists for this period
                    $existingBill = Bill::where('customer_id', $customer->id)
                        ->where('water_meter_id', $meter->id)
                        ->whereMonth('bill_date', $billDate->month)
                        ->whereYear('bill_date', $billDate->year)
                        ->first();

                    if ($existingBill) {
                        continue; // Skip if bill already exists
                    }

                    // Only a reading taken in this billing month can produce a bill.
                    $latestReading = $meter->meterReadings()
                        ->whereBetween('reading_date', [$billingPeriodFrom, $billingPeriodTo])
                        ->latest('reading_date')
                        ->latest('id')
                        ->first();

                    if (!$latestReading) {
                        $skippedCount++;
                        continue;
                    }

                    // Units since the last dial before this month.
                    $previousReading = $meter->meterReadings()
                        ->where('reading_date', '<', $billingPeriodFrom)
                        ->latest('reading_date')
                        ->latest('id')
                        ->first();

                    $prevReading = $previousReading ? $previousReading->current_reading : $meter->initial_reading;
                    $consumption = max(0, $latestReading->current_reading - $prevReading);

                    // Calculate charges
                    $customerType = $customer->billingCategory();
                    $charges = Rate::calculateCharges($customerType, $consumption, $billDate);

                    // Create bill
                    $bill = Bill::create([
                        'customer_id' => $customer->id,
                        'water_meter_id' => $meter->id,
                        'meter_reading_id' => $latestReading->id,
                        'bill_date' => $billDate,
                        'due_date' => $dueDate,
                        'billing_period_from' => $billingPeriodFrom,
                        'billing_period_to' => $billingPeriodTo,
                        'previous_reading' => $prevReading,
                        'current_reading' => $latestReading->current_reading,
                        'consumption' => $consumption,
                        'water_charges' => $charges['water_charges'],
                        'fixed_charges' => $charges['fixed_charges'],
                        'rate_breakdown' => $charges['breakdown'],
                        'status' => 'generated'
                    ]);

                    app(BillPaymentService::class)->applyWalletCredit($bill, auth()->id(), [
                        'source' => 'monthly_bill_wallet',
                        'notes' => 'Auto-applied wallet credit when the monthly bill was created',
                        'skip_sms' => true,
                    ]);

                    // Mark reading as billed
                    $latestReading->markAsBilled();
                    $generatedCount++;
                }
            }

            DB::commit();

            $message = "Generated {$generatedCount} bills for {$billDate->format('F Y')}.";
            if ($skippedCount > 0) {
                $message .= " {$skippedCount} meters had no reading this month and were not billed.";
            }

            return redirect()->route('bills.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error generating bills: ' . $e->getMessage());
            return redirect()->route('bills.index')
                ->with('error', 'Failed to generate bills. Please try again.');
        }
    }

    /**
     * Add one other charge to every open bill this month in a division.
     */
    public function addDivisionCharge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'division_id' => 'required|exists:divisions,id',
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'description' => 'required|string|max:120',
        ]);

        $division = Division::findOrFail($validated['division_id']);
        $amount = round((float) $validated['amount'], 2);
        $description = trim($validated['description']);
        $month = Carbon::now();
        $note = 'Other charge: '.$description.' Rs. '.number_format($amount, 2);

        $monthBills = Bill::query()
            ->whereHas('customer', function ($customer) use ($division) {
                $customer->where('division_id', $division->id);
            })
            ->whereMonth('bill_date', $month->month)
            ->whereYear('bill_date', $month->year);

        $openBills = (clone $monthBills)
            ->where('balance_amount', '>', 0)
            ->whereNotIn('status', ['paid', 'cancelled'])
            ->get();

        $paidCount = (clone $monthBills)
            ->where(function ($query) {
                $query->where('status', 'paid')->orWhere('balance_amount', '<=', 0);
            })
            ->count();

        $customersWithBill = (clone $monthBills)->distinct()->count('customer_id');
        $customersInDivision = Customer::where('division_id', $division->id)->count();
        $withoutBill = max(0, $customersInDivision - $customersWithBill);

        if ($openBills->isEmpty()) {
            return redirect()->route('bills.index')->with('error', 'No open bills this month in '.$division->name.'. Generate those bills first, then add the other charge.');
        }

        DB::transaction(function () use ($openBills, $amount, $note) {
            foreach ($openBills as $bill) {
                $bill->service_charges = round((float) $bill->service_charges + $amount, 2);
                $bill->notes = trim(($bill->notes ? $bill->notes."\n" : '').$note);
                $bill->save();
            }
        });

        $message = 'Added Rs. '.number_format($amount, 2).' ('.$description.') to '.$openBills->count().' open '.($openBills->count() === 1 ? 'bill' : 'bills').' in '.$division->name.' for '.$month->format('F Y').'.';
        if ($paidCount > 0) {
            $message .= ' '.$paidCount.' paid '.($paidCount === 1 ? 'bill was' : 'bills were').' left unchanged.';
        }
        if ($withoutBill > 0) {
            $message .= ' '.$withoutBill.' '.($withoutBill === 1 ? 'customer has' : 'customers have').' no bill this month.';
        }

        return redirect()->route('bills.index')->with('success', $message);
    }

    /**
     * Mark bill as sent.
     */
    public function send(Bill $bill): RedirectResponse
    {
        try {
            $bill->markAsSent();
            return redirect()->route('bills.show', $bill)
                ->with('success', 'Bill marked as sent successfully.');
        } catch (\Exception $e) {
            Log::error('Error marking bill as sent: ' . $e->getMessage());
            return redirect()->route('bills.show', $bill)
                ->with('error', 'Failed to mark bill as sent. Please try again.');
        }
    }

    /**
     * Record payment for a bill.
     */
    public function recordPayment(Request $request, Bill $bill, BillPaymentService $payments): RedirectResponse
    {
        $request->validate([
            'amount' => 'nullable|numeric|min:0',
            'use_wallet' => 'nullable|boolean',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque,card',
            'payment_date' => 'required|date',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            $result = $payments->collect(
                $bill->customer,
                [$bill->id],
                (float) $request->input('amount', 0),
                $request->boolean('use_wallet'),
                $request->payment_method,
                \App\Models\Payment::parsePaidOn($request->payment_date)->toDateTimeString(),
                $request->reference,
                $request->notes,
                $request->user()?->id
            );
        } catch (\InvalidArgumentException $exception) {
            return redirect()->route('bills.show', $bill)->with('error', $exception->getMessage());
        } catch (\Exception $exception) {
            \Log::error('Error recording payment: '.$exception->getMessage());

            return redirect()->route('bills.show', $bill)
                ->with('error', 'Failed to record payment. Please try again.');
        }

        $parts = [];
        $applied = collect($result['applied'])->sum('amount');
        if ($applied > 0) {
            $parts[] = 'Rs. '.number_format($applied, 2).' recorded on '.$bill->bill_number;
        }
        if ($result['wallet_added'] > 0) {
            $parts[] = 'Rs. '.number_format($result['wallet_added'], 2).' added to the customer wallet';
        }
        if ($result['wallet_used'] > 0) {
            $parts[] = 'Rs. '.number_format($result['wallet_used'], 2).' used from the wallet';
        }
        if (($result['sms_sent'] ?? 0) > 0) {
            $parts[] = 'Payment SMS sent';
        } elseif (($result['sms_skipped'] ?? 0) > 0) {
            $parts[] = 'Payment SMS not sent (check phone number or SMS settings)';
        }

        return redirect()->route('bills.show', $bill)->with('success', implode('. ', $parts).'.');
    }

    /**
     * Generate printable bill.
     */
    public function print(Request $request, Bill $bill): View
    {
        $bill->load(['customer', 'waterMeter', 'meterReading', 'payments']);
        $language = in_array($request->input('lang'), ['en', 'si', 'ta', 'both', 'all'], true)
            ? $request->input('lang')
            : 'both';
        $format = $request->input('format') === 'thermal' ? 'thermal' : 'a4';

        return view('bills.dunsinane', compact('bill', 'language', 'format'));
    }

    /**
     * Download system bill as PDF (A4).
     */
    public function pdf(Bill $bill): Response
    {
        $bill->load(['customer', 'waterMeter', 'meterReading', 'payments']);

        $pdf = Pdf::loadView('bills.print', [
            'bill' => $bill,
            'forPdf' => true,
        ])->setPaper('a4', 'portrait');

        $filename = 'bill_'.$bill->bill_number.'_'.now()->format('Ymd_His').'.pdf';

        return $pdf->download($filename);
    }

    public function rebill(Bill $bill): RedirectResponse
    {
        if ($bill->status === 'paid') {
            return redirect()->route('bills.show', $bill)->with('error', 'A paid bill cannot be recalculated.');
        }

        if ($bill->isOpeningBalance()) {
            return redirect()->route('bills.show', $bill)
                ->with('error', 'Opening balance bills keep the typed starting amount and cannot be recalculated from the tariff.');
        }

        $bill->rebill();

        return redirect()->route('bills.show', $bill)->with('success', 'Bill recalculated from the current tariff.');
    }

    /**
     * Get bills data for AJAX requests.
     */
    public function getBillsData(Request $request)
    {
        $query = Bill::with(['customer', 'waterMeter']);

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $bills = $query->latest('bill_date')->take(10)->get();

        return response()->json($bills);
    }

    /**
     * Calculate late fees for overdue bills.
     */
    public function calculateLateFees(): RedirectResponse
    {
        try {
            $overdueBills = Bill::overdue()->get();
            $updatedCount = 0;

            foreach ($overdueBills as $bill) {
                $daysOverdue = $bill->getDaysOverdue();
                
                // Calculate late fee (e.g., 2% per month or Rs. 50 minimum)
                $lateFeeRate = 0.02; // 2% per month
                $minimumLateFee = 50;
                $monthsOverdue = ceil($daysOverdue / 30);
                
                $lateFee = max($minimumLateFee, $bill->total_amount * $lateFeeRate * $monthsOverdue);
                
                if ($bill->late_fees < $lateFee) {
                    $bill->addLateFees($lateFee - $bill->late_fees);
                    $updatedCount++;
                }
            }

            return redirect()->route('bills.index')
                ->with('success', "Late fees calculated for {$updatedCount} overdue bills.");
        } catch (\Exception $e) {
            Log::error('Error calculating late fees: ' . $e->getMessage());
            return redirect()->route('bills.index')
                ->with('error', 'Failed to calculate late fees. Please try again.');
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Division;
use App\Models\SmsNotification;
use App\Models\SmsTemplate;
use App\Services\NotifyLkSmsService;
use App\Services\SmsNotificationService;
use App\Services\SmsTemplateService;
use App\Services\SmsWalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BulkSmsController extends Controller
{
    private const MESSAGE_MAX = 612;

    private const PLACEHOLDERS = [
        'customer_name' => 'Customer name',
        'account_number' => 'Account number',
        'bill_number' => 'Latest open bill number',
        'bill_amount' => 'Latest open bill amount',
        'outstanding_amount' => 'Total outstanding',
        'due_date' => 'Due date',
        'payment_link' => 'Signed bill / pay link',
    ];

    public function create(Request $request): View
    {
        $searchResults = collect();
        if ($request->filled('search') || $request->filled('filter_division') || $request->filled('filter_status')) {
            $searchResults = $this->search($request)->limit(50)->get();
        }

        // Keep previously ticked customers visible after Preview / validation (the old page lost them).
        $selectedIds = collect(old('customer_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        $selectedCustomers = $selectedIds->isEmpty()
            ? collect()
            : Customer::with('division')
                ->whereIn('id', $selectedIds->all())
                ->orderBy('account_number')
                ->get();

        $divisions = Division::query()
            ->orderBy('name')
            ->withCount([
                'customers as eligible_count' => fn ($q) => $q
                    ->where('status', 'active')
                    ->whereNotNull('phone')
                    ->where('phone', '!=', ''),
            ])
            ->get();

        return view('sms.bulk', [
            'divisions' => $divisions,
            'searchResults' => $searchResults,
            'selectedCustomers' => $selectedCustomers,
            'eligibleCount' => $this->eligibleQuery()->count(),
            'starter' => SmsTemplate::bodyFor('custom', "Dear {customer_name},\nAccount: {account_number}\n\n"),
            'costPerSegment' => (float) config('sms.cost_per_segment', 0),
            'placeholders' => self::PLACEHOLDERS,
            'messageMax' => self::MESSAGE_MAX,
            'smsEnabled' => SmsTemplate::allows('custom') && $this->smsGloballyEnabled(),
            'walletBalance' => app(SmsWalletService::class)->balance(),
            'walletEmpty' => app(SmsWalletService::class)->isEmpty(),
            'divisionEligible' => $divisions->mapWithKeys(fn (Division $d) => [(string) $d->id => (int) $d->eligible_count]),
        ]);
    }

    public function store(Request $request, SmsNotificationService $sms, SmsTemplateService $templates, NotifyLkSmsService $gateway, SmsWalletService $wallet): RedirectResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:'.self::MESSAGE_MAX,
            'division_ids' => 'nullable|array',
            'division_ids.*' => 'integer|exists:divisions,id',
            'customer_ids' => 'nullable|array',
            'customer_ids.*' => 'integer|exists:customers,id',
            'send_all' => 'nullable|boolean',
            'confirm_send' => 'nullable|boolean',
            'preview' => 'nullable|boolean',
        ]);

        if (! SmsTemplate::allows('custom') || ! $this->smsGloballyEnabled()) {
            return $this->backToForm($request)
                ->with('error', 'Custom SMS is turned off. Enable SMS and the Custom SMS template in SMS Settings / Templates.');
        }

        if ($wallet->isEmpty() && ! $request->boolean('preview')) {
            return $this->backToForm($request)
                ->with('error', 'SMS wallet balance is Rs. 0.00. Ask a Super Admin to top up SMS credit before sending.');
        }

        $recipients = $this->recipients($validated);
        $validRecipients = $this->validRecipients($recipients, $gateway);

        if ($validRecipients->isEmpty() && ! $request->boolean('preview')) {
            return $this->backToForm($request)
                ->with('error', 'No recipients with a valid mobile number. Tick Entire base, a division, or individual customers.');
        }

        $first = $validRecipients->first() ?? $recipients->first();
        $preview = $first
            ? $templates->replaceVariables($validated['message'], $this->variables($first, $templates))
            : $templates->replaceVariables($validated['message'], [
                'customer_name' => 'Sample Customer',
                'account_number' => 'CP/NE/DN/FD/001',
                'bill_number' => 'BILL-0001',
                'bill_amount' => '1,250.00',
                'outstanding_amount' => '1,250.00',
                'due_date' => now()->addDays(14)->format('M d, Y'),
                'payment_link' => url('/'),
            ]);

        $segments = NotifyLkSmsService::segmentCount($preview);
        $costEach = $segments * (float) config('sms.cost_per_segment', 0);
        $previewMeta = [
            'recipients' => $validRecipients->count(),
            'selected' => $recipients->count(),
            'invalid' => max(0, $recipients->count() - $validRecipients->count()),
            'segments' => $segments,
            'cost_each' => $costEach,
            'cost' => $costEach * $validRecipients->count(),
            'preview_name' => $first?->full_name,
            'preview_account' => $first?->account_number,
            'preview_phone' => $first?->phone,
        ];

        if ($request->boolean('preview') || ! $request->boolean('confirm_send')) {
            $redirect = $this->backToForm($request)
                ->with('preview', $preview)
                ->with('preview_meta', $previewMeta);

            if (! $request->boolean('preview') && ! $request->boolean('confirm_send')) {
                $redirect->with('error', 'Tick “I confirm this message should be sent” before sending.');
            } elseif ($validRecipients->isEmpty()) {
                $redirect->with('error', 'Preview shown, but no valid mobile numbers are in the current selection.');
            }

            return $redirect;
        }

        set_time_limit(0);
        $batchId = (string) Str::uuid();
        $queued = 0;
        $skipped = 0;
        $seen = [];

        foreach ($validRecipients as $customer) {
            $phone = preg_replace('/\D+/', '', (string) $customer->phone);
            if ($phone === '' || isset($seen[$phone])) {
                $skipped++;
                continue;
            }
            $seen[$phone] = true;

            $message = $templates->replaceVariables($validated['message'], $this->variables($customer, $templates));
            if ($sms->sendCustomNotification($customer, $message, null, ['batch_id' => $batchId])) {
                $queued++;
            } else {
                $skipped++;
            }
        }

        if ($queued === 0) {
            return $this->backToForm($request)
                ->with('preview', $preview)
                ->with('preview_meta', $previewMeta)
                ->with('error', "Nothing was queued. Skipped {$skipped}. Check that SMS is enabled and numbers are valid.");
        }

        $msg = "Queued {$queued} custom SMS".($queued === 1 ? '' : 'es').'.';
        if ($skipped > 0) {
            $msg .= " Skipped {$skipped} (invalid, duplicate, or blocked).";
        }

        return redirect()
            ->route('sms.bulk.progress', $batchId)
            ->with('success', $msg.' Live progress is updating below.');
    }

    public function progress(string $batchId): View
    {
        abort_unless(Str::isUuid($batchId), 404);

        $exists = SmsNotification::query()->where('batch_id', $batchId)->exists();
        abort_unless($exists, 404);

        return view('sms.bulk-progress', [
            'batchId' => $batchId,
            'statusUrl' => route('sms.bulk.progress.status', $batchId),
            'logsUrl' => route('sms.index', ['type' => 'custom']),
            'bulkUrl' => route('sms.bulk'),
        ]);
    }

    public function progressStatus(string $batchId): JsonResponse
    {
        abort_unless(Str::isUuid($batchId), 404);

        $base = SmsNotification::query()->where('batch_id', $batchId);
        abort_unless((clone $base)->exists(), 404);

        $counts = (clone $base)
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status');

        $total = (int) $counts->sum();
        $pending = (int) ($counts['pending'] ?? 0);
        $sent = (int) ($counts['sent'] ?? 0);
        $failed = (int) ($counts['failed'] ?? 0);
        $cancelled = (int) ($counts['cancelled'] ?? 0);
        $finished = $sent + $failed + $cancelled;
        $done = $total > 0 && $pending === 0;

        $recent = SmsNotification::query()
            ->with(['customer:id,first_name,last_name,account_number'])
            ->where('batch_id', $batchId)
            ->whereIn('status', ['sent', 'failed', 'cancelled'])
            ->orderByDesc('updated_at')
            ->limit(20)
            ->get()
            ->map(fn (SmsNotification $n) => [
                'id' => $n->id,
                'status' => $n->status,
                'phone' => $n->phone_number,
                'account' => $n->customer?->account_number,
                'name' => $n->customer?->full_name,
                'error' => $n->error_message,
                'at' => optional($n->sent_at ?? $n->updated_at)?->format('h:i:s A'),
            ]);

        return response()->json([
            'batch_id' => $batchId,
            'total' => $total,
            'pending' => $pending,
            'sent' => $sent,
            'failed' => $failed,
            'cancelled' => $cancelled,
            'finished' => $finished,
            'percent' => $total > 0 ? round(($finished / $total) * 100, 1) : 0,
            'done' => $done,
            'recent' => $recent,
        ]);
    }

    private function backToForm(Request $request): RedirectResponse
    {
        // Fresh GET rebuilds the CSRF token (avoids a stale tab looking like a broken Send button).
        return redirect()->route('sms.bulk', $request->only(['search', 'filter_division', 'filter_status']))
            ->withInput();
    }

    private function recipients(array $validated): Collection
    {
        $ids = collect();

        if (! empty($validated['send_all'])) {
            $ids = $ids->merge($this->eligibleQuery()->pluck('id'));
        }

        if (! empty($validated['division_ids'])) {
            $ids = $ids->merge(
                $this->eligibleQuery()->whereIn('division_id', $validated['division_ids'])->pluck('id')
            );
        }

        if (! empty($validated['customer_ids'])) {
            $ids = $ids->merge($validated['customer_ids']);
        }

        $unique = $ids->map(fn ($id) => (int) $id)->unique()->filter()->values();
        if ($unique->isEmpty()) {
            return collect();
        }

        return Customer::with(['bills', 'division'])
            ->whereIn('id', $unique->all())
            ->orderBy('account_number')
            ->get();
    }

    private function validRecipients(Collection $recipients, NotifyLkSmsService $gateway): Collection
    {
        return $recipients
            ->filter(fn (Customer $c) => filled($c->phone) && $gateway->hasValidPhone((string) $c->phone))
            ->values();
    }

    private function variables(Customer $customer, SmsTemplateService $templates): array
    {
        $bill = $customer->bills
            ->where('balance_amount', '>', 0)
            ->sortByDesc('bill_date')
            ->first();

        $values = [
            'customer_name' => $customer->full_name,
            'account_number' => $customer->account_number,
        ];

        return $bill ? array_merge($templates->billVariables($bill), $values) : $values;
    }

    private function eligibleQuery()
    {
        return Customer::query()
            ->where('status', 'active')
            ->whereNotNull('phone')
            ->where('phone', '!=', '');
    }

    private function search(Request $request)
    {
        $query = Customer::query()->with('division');

        if ($request->filled('filter_status')) {
            $query->where('status', $request->filter_status);
        }

        if ($request->filled('filter_division')) {
            $query->where('division_id', $request->filter_division);
        }

        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(function ($inner) use ($term) {
                $inner->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('account_number', 'like', $term)
                    ->orWhere('reference_number', 'like', $term)
                    ->orWhere('phone', 'like', $term);
            });
        }

        return $query->orderBy('account_number');
    }

    private function smsGloballyEnabled(): bool
    {
        $stored = \App\Models\SystemConfiguration::get('sms_enabled');
        if ($stored === null) {
            return (bool) config('sms.notifications.enabled', true);
        }

        return ! in_array($stored, ['0', 0, false], true);
    }
}

<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'bill_id',
        'customer_id',
        'received_by',
        'receipt_number',
        'amount',
        'payment_method',
        'paid_on',
        'reference',
        'notes',
        'collection_batch_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_on' => 'datetime',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function walletEntries(): HasMany
    {
        return $this->hasMany(WalletEntry::class);
    }

    /**
     * Receipt SMS rows for this payment, newest first. A payment has none when the customer
     * had no usable mobile number at the time.
     */
    public function receiptSms(): HasMany
    {
        return $this->hasMany(SmsNotification::class)
            ->where('type', 'payment_confirmation')
            ->orderByDesc('id');
    }

    public function overpaymentEntries(): HasMany
    {
        return $this->hasMany(WalletEntry::class)
            ->where('reason', 'overpayment')
            ->where('amount', '>', 0);
    }

    /**
     * Extra cash from this payment that was credited to the customer wallet.
     */
    public function walletAddedAmount(): float
    {
        if ($this->payment_method === 'wallet') {
            return 0.0;
        }

        // Only rows still linked to this payment. Do not match orphan (payment_id null) rows
        // by timestamp — that re-attaches cash from deleted/reversed receipts.
        return round((float) ($this->relationLoaded('overpaymentEntries')
            ? $this->overpaymentEntries->sum('amount')
            : $this->overpaymentEntries()->sum('amount')), 2);
    }

    /**
     * Exact cash/payment received for this receipt (bill portion + wallet overpayment).
     */
    public function exactPaidAmount(): float
    {
        return round((float) $this->amount + $this->walletAddedAmount(), 2);
    }

    /**
     * All payment rows from the same Take Payment click (one per bill slice).
     * Falls back to same-second office siblings when older rows have no batch id.
     */
    public function collectionPayments(): \Illuminate\Support\Collection
    {
        if (filled($this->collection_batch_id)) {
            return static::query()
                ->with(['bill', 'overpaymentEntries', 'receiver'])
                ->where('collection_batch_id', $this->collection_batch_id)
                ->orderBy('id')
                ->get();
        }

        if ($this->isAutoWalletCredit() || ! $this->paid_on || ! $this->received_by) {
            return collect([$this->loadMissing(['bill', 'overpaymentEntries', 'receiver'])]);
        }

        $siblings = static::query()
            ->with(['bill', 'overpaymentEntries', 'receiver'])
            ->where('customer_id', $this->customer_id)
            ->where('received_by', $this->received_by)
            ->where('payment_method', $this->payment_method)
            ->where('paid_on', $this->paid_on)
            ->where('id', '!=', $this->id)
            ->whereNull('collection_batch_id')
            ->whereBetween('created_at', [
                optional($this->created_at)?->copy()->subSeconds(3) ?? now()->subSeconds(3),
                optional($this->created_at)?->copy()->addSeconds(3) ?? now()->addSeconds(3),
            ])
            ->orderBy('id')
            ->get();

        if ($siblings->isEmpty()) {
            return collect([$this->loadMissing(['bill', 'overpaymentEntries', 'receiver'])]);
        }

        return $siblings->prepend($this->loadMissing(['bill', 'overpaymentEntries', 'receiver']))->sortBy('id')->values();
    }

    /**
     * Customer-facing total for a collection (what they paid in that Take Payment).
     */
    public function collectionCashReceived(): float
    {
        return round((float) $this->collectionPayments()
            ->filter(fn (self $payment) => $payment->payment_method !== 'wallet')
            ->sum(fn (self $payment) => $payment->exactPaidAmount()), 2);
    }

    public function collectionWalletUsed(): float
    {
        return round((float) $this->collectionPayments()
            ->where('payment_method', 'wallet')
            ->sum('amount'), 2);
    }

    /**
     * Wallet credit applied automatically when a bill is created (reading submit, monthly generate, etc.).
     * This is not a cash collection by a staff member, so no receiver is shown.
     */
    public function isAutoWalletCredit(): bool
    {
        if ($this->payment_method !== 'wallet') {
            return false;
        }

        return $this->received_by === null
            || str_starts_with((string) $this->notes, 'Auto-applied wallet credit');
    }

    /**
     * Label for "Received by" on receipts, reports, and exports.
     */
    public function receivedByLabel(): string
    {
        if ($this->isAutoWalletCredit()) {
            return 'Wallet (auto-applied)';
        }

        return $this->receiver?->name ?? 'Office';
    }

    public function paidOnDisplay(string $format = 'Y-m-d H:i'): string
    {
        return optional($this->paid_on)->timezone(config('app.timezone'))->format($format) ?? '—';
    }

    public function getLogName(): string
    {
        return $this->receipt_number ?: 'Payment #'.$this->id;
    }

    /**
     * Accept date, datetime-local, or full datetime and keep a real timestamp.
     */
    public static function parsePaidOn(mixed $value): Carbon
    {
        if ($value instanceof Carbon) {
            return $value->copy()->timezone(config('app.timezone'));
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return now();
        }

        $parsed = Carbon::parse(str_replace('T', ' ', $raw), config('app.timezone'));

        // Date-only values (no time) get the current clock so new payments are stamped.
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            if ($parsed->isSameDay(now())) {
                return now();
            }

            return $parsed->startOfDay();
        }

        return $parsed;
    }

    public static function nextReceiptNumber(): string
    {
        $prefix = 'RC'.now()->format('Ym');
        $last = static::where('receipt_number', 'like', $prefix.'%')->orderByDesc('receipt_number')->value('receipt_number');
        $sequence = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
    }
}

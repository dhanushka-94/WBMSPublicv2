<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;
use App\Helpers\SystemConfig;
use App\Services\SmsNotificationService;
use App\Models\SmsNotification;

class Bill extends Model
{
    use HasFactory;

    /**
     * Payment window in days including the bill issue date (default 14).
     * Example: issued 22 Nov → due 5 Dec (day 1 = issue day).
     */
    public static function dueDays(): int
    {
        $days = (int) SystemConfig::get('bill_due_days', 14);

        return max(1, $days);
    }

    /**
     * Due date = issue date + (due days − 1), so the window includes the issue day.
     */
    public static function dueDateFrom(Carbon|string|null $billDate = null): Carbon
    {
        $issued = $billDate instanceof Carbon
            ? $billDate->copy()->startOfDay()
            : Carbon::parse($billDate ?: now())->startOfDay();

        return $issued->copy()->addDays(self::dueDays() - 1);
    }

    protected $fillable = [
        'customer_id',
        'water_meter_id',
        'meter_reading_id',
        'bill_number',
        'bill_date',
        'due_date',
        'billing_period_from',
        'billing_period_to',
        'previous_reading',
        'current_reading',
        'consumption',
        'water_charges',
        'fixed_charges',
        'service_charges',
        'damage_charges',
        'late_fees',
        'taxes',
        'adjustments',
        'total_amount',
        'paid_amount',
        'balance_amount',
        'status',
        'rate_breakdown',
        'notes',
        'sent_at',
        'paid_at'
    ];

    protected $casts = [
        'bill_date' => 'date',
        'due_date' => 'date',
        'billing_period_from' => 'date',
        'billing_period_to' => 'date',
        'previous_reading' => 'decimal:2',
        'current_reading' => 'decimal:2',
        'consumption' => 'decimal:2',
        'water_charges' => 'decimal:2',
        'fixed_charges' => 'decimal:2',
        'service_charges' => 'decimal:2',
        'damage_charges' => 'decimal:2',
        'late_fees' => 'decimal:2',
        'taxes' => 'decimal:2',
        'adjustments' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'balance_amount' => 'decimal:2',
        'rate_breakdown' => 'array',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime'
    ];

    // Relationships
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function meterReading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class);
    }

    public function smsNotifications(): HasMany
    {
        return $this->hasMany(SmsNotification::class);
    }

    /**
     * The newest SMS of one type for this bill (new_bill, due_reminder, overdue_alert...).
     * Eager load smsNotifications on lists so this does not query once per row.
     */
    public function latestSms(string $type): ?SmsNotification
    {
        return $this->smsNotifications->where('type', $type)->sortByDesc('id')->first();
    }

    // Scopes
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeGenerated($query)
    {
        return $query->where('status', 'generated');
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    public function scopePaid($query)
    {
        return $query->where('status', 'paid');
    }

    public function scopeOverdue($query)
    {
        return $query->where('status', 'overdue');
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['generated', 'sent', 'overdue'])
            ->where('balance_amount', '>', 0);
    }

    public function scopeDueToday($query)
    {
        return $query->where('due_date', Carbon::today());
    }

    public function scopeOverdueToday($query)
    {
        return $query->where('due_date', '<', Carbon::today())
            ->whereIn('status', ['generated', 'sent']);
    }

    // Model Events
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($bill) {
            if (empty($bill->bill_number)) {
                $bill->bill_number = $bill->generateBillNumber();
            }
        });

        static::saving(function ($bill) {
            $bill->calculateTotalAmount();
            $bill->updateBalance();
            $bill->updateStatusBasedOnPayment();
        });

        static::created(function ($bill) {
            if ($bill->status === 'generated') {
                try {
                    $bill->sendNewBillNotification();
                } catch (\Throwable $exception) {
                    \Illuminate\Support\Facades\Log::warning('New bill SMS was not sent: '.$exception->getMessage());
                }
            }
        });

        static::updated(function ($bill) {
            // Send SMS notifications based on status changes
            if ($bill->wasChanged('status')) {
                switch ($bill->status) {
                    case 'generated':
                        $bill->sendNewBillNotification();
                        break;
                    case 'sent':
                        // Bill marked as sent manually - could send confirmation SMS
                        break;
                    case 'overdue':
                        $bill->sendOverdueAlert();
                        break;
                }
            }

            // Send payment confirmation when payment is recorded
            if ($bill->wasChanged('paid_amount') && $bill->paid_amount > $bill->getOriginal('paid_amount') && empty($bill->deferPaymentSms)) {
                $paidAmount = $bill->paid_amount - $bill->getOriginal('paid_amount');
                $bill->sendPaymentConfirmation($paidAmount);
            }

            // Send late fee notice when late fees are added
            if ($bill->wasChanged('late_fees') && $bill->late_fees > $bill->getOriginal('late_fees')) {
                $lateFeeAmount = $bill->late_fees - $bill->getOriginal('late_fees');
                $bill->sendLateFeeNotice($lateFeeAmount);
            }
        });
    }

    // Helper methods
    public function generateBillNumber(): string
    {
        $year = $this->bill_date ? $this->bill_date->year : Carbon::now()->year;
        $month = $this->bill_date ? $this->bill_date->format('m') : Carbon::now()->format('m');
        
        $lastBill = static::where('bill_number', 'like', "WB{$year}{$month}%")
            ->latest('bill_number')
            ->first();

        if ($lastBill) {
            $lastNumber = intval(substr($lastBill->bill_number, -4));
            $newNumber = str_pad($lastNumber + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $newNumber = '0001';
        }

        return "WB{$year}{$month}{$newNumber}";
    }

    public function calculateTotalAmount(): void
    {
        $this->total_amount = $this->water_charges +
                             $this->fixed_charges +
                             $this->service_charges +
                             $this->damage_charges +
                             $this->late_fees +
                             $this->taxes +
                             $this->adjustments;
    }

    public function updateBalance(): void
    {
        $this->balance_amount = $this->total_amount - $this->paid_amount;
    }

    protected function updateStatusBasedOnPayment(): void
    {
        if ($this->balance_amount <= 0 && $this->paid_amount > 0) {
            $this->status = 'paid';
            if (!$this->paid_at) {
                $this->paid_at = Carbon::now();
            }

            return;
        }

        if ($this->balance_amount > 0) {
            $this->paid_at = null;

            if ($this->due_date && $this->due_date->lt(Carbon::now())) {
                $this->status = 'overdue';
            } elseif ($this->sent_at) {
                $this->status = 'sent';
            } elseif ($this->status === 'paid' || $this->status === 'overdue') {
                $this->status = 'generated';
            }
        }
    }

    public function generateFromReading(MeterReading $reading): self
    {
        $customer = $reading->waterMeter->customer;
        $charges = Rate::calculateCharges(
            $customer->billingCategory(),
            $reading->consumption,
            $this->bill_date ?? Carbon::now()
        );

        $this->customer_id = $customer->id;
        $this->water_meter_id = $reading->water_meter_id;
        $this->meter_reading_id = $reading->id;
        $this->bill_date = Carbon::now();
        $this->due_date = self::dueDateFrom($this->bill_date);
        $this->billing_period_from = $reading->reading_date->startOfMonth();
        $this->billing_period_to = $reading->reading_date->endOfMonth();
        $this->previous_reading = $reading->previous_reading;
        $this->current_reading = $reading->current_reading;
        $this->consumption = $reading->consumption;
        $this->water_charges = $charges['water_charges'];
        $this->fixed_charges = $charges['fixed_charges'];
        $this->rate_breakdown = $charges['breakdown'];
        $this->status = 'draft';

        return $this;
    }

    /**
     * Cash/wallet settlement shown on the bill print/receipt.
     *
     * @return array{
     *   bill_total: float,
     *   applied_to_bill: float,
     *   cash_received: float,
     *   wallet_used: float,
     *   wallet_added: float,
     *   bill_balance: float,
     *   wallet_balance: float,
     *   receipts: string
     * }
     */
    public function settlementSummary(): array
    {
        $this->loadMissing(['payments', 'customer']);

        $payments = $this->payments;
        $appliedToBill = round((float) $payments->sum('amount'), 2);
        $walletUsed = round((float) $payments->where('payment_method', 'wallet')->sum('amount'), 2);
        $cashOnBill = round((float) $payments->where('payment_method', '!=', 'wallet')->sum('amount'), 2);

        $paymentIds = $payments->pluck('id')->filter()->all();
        $walletAdded = 0.0;

        // Only overpayments still tied to living payments on this bill.
        // Orphan rows (payment deleted → payment_id nulled) must not keep showing cash received.
        if ($paymentIds !== []) {
            $walletAdded = round((float) WalletEntry::query()
                ->where('reason', 'overpayment')
                ->where('amount', '>', 0)
                ->whereIn('payment_id', $paymentIds)
                ->sum('amount'), 2);
        }

        return [
            'bill_total' => round((float) $this->total_amount, 2),
            'applied_to_bill' => $appliedToBill,
            'cash_received' => round($cashOnBill + $walletAdded, 2),
            'wallet_used' => $walletUsed,
            'wallet_added' => $walletAdded,
            'bill_balance' => round((float) $this->balance_amount, 2),
            'wallet_balance' => round((float) ($this->customer?->wallet_balance ?? 0), 2),
            'receipts' => $payments->pluck('receipt_number')->filter()->implode(', '),
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public bool $deferPaymentSms = false;

    public ?bool $lastPaymentSmsSent = null;

    public ?Payment $lastRecordedPayment = null;

    public function recordPayment(float $amount, string $paymentMethod = 'cash', array $details = []): bool
    {
        if ($amount <= 0 || $amount > $this->balance_amount) {
            return false;
        }

        $this->deferPaymentSms = true;
        $this->lastPaymentSmsSent = null;
        $this->lastRecordedPayment = null;
        $this->paid_amount += $amount;
        $this->save();

        $payment = Payment::create([
            'bill_id' => $this->id,
            'customer_id' => $this->customer_id,
            // Explicit null = system auto-applied (no staff receiver). Missing key = logged-in user.
            'received_by' => array_key_exists('received_by', $details) ? $details['received_by'] : auth()->id(),
            'receipt_number' => Payment::nextReceiptNumber(),
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'paid_on' => Payment::parsePaidOn($details['paid_on'] ?? now()),
            'reference' => $details['reference'] ?? null,
            'notes' => $details['notes'] ?? null,
            'collection_batch_id' => $details['collection_batch_id'] ?? null,
        ]);

        $this->lastPaymentSmsSent = !empty($details['skip_sms'])
            ? false
            : $this->sendPaymentConfirmation($amount, $payment);
        $this->lastRecordedPayment = $payment->fresh(['customer', 'bill', 'receiver']);

        if (empty($details['skip_activity_log'])) {
            try {
                ActivityLog::logPaymentCreated($this->lastRecordedPayment, [
                    'sms_sent' => (bool) $this->lastPaymentSmsSent,
                    'source' => $details['source'] ?? 'office',
                ]);
            } catch (\Throwable $exception) {
                \Log::warning('Payment activity log failed: '.$exception->getMessage());
            }
        }

        return true;
    }

    public function isOpeningBalance(): bool
    {
        $notes = strtolower(trim((string) $this->notes));

        if ($notes === 'opening balance' || str_starts_with($notes, 'opening balance')) {
            return true;
        }

        // Imported / initial dues: amount stored only in adjustments, no consumption charges
        return (float) $this->consumption <= 0
            && (float) $this->water_charges <= 0
            && (float) $this->fixed_charges <= 0
            && (float) $this->adjustments > 0;
    }

    public function rebill(): void
    {
        if ($this->isOpeningBalance()) {
            throw new \RuntimeException('Opening balance bills cannot be recalculated from the tariff.');
        }

        $customer = $this->customer;
        $charges = Rate::calculateCharges(
            $customer->billingCategory(),
            (float) $this->consumption,
            $this->bill_date
        );

        $this->update([
            'water_charges' => $charges['water_charges'],
            'fixed_charges' => $charges['fixed_charges'],
            'rate_breakdown' => $charges['breakdown'],
        ]);
    }

    public function markAsSent(): bool
    {
        $this->status = 'sent';
        $this->sent_at = Carbon::now();
        return $this->save();
    }

    public function addLateFees(float $amount): bool
    {
        $this->late_fees += $amount;
        return $this->save();
    }

    public function addAdjustment(float $amount, string $reason = null): bool
    {
        $this->adjustments += $amount;
        if ($reason && $this->notes) {
            $this->notes .= "\nAdjustment: {$reason}";
        } elseif ($reason) {
            $this->notes = "Adjustment: {$reason}";
        }
        return $this->save();
    }

    public function isOverdue(): bool
    {
        return $this->due_date < Carbon::now() && $this->balance_amount > 0;
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid' || $this->balance_amount <= 0;
    }

    public function getDaysOverdue(): int
    {
        if (!$this->isOverdue()) {
            return 0;
        }

        // Carbon 3 returns a float; use whole calendar days for display/logic.
        return (int) $this->due_date->copy()->startOfDay()->diffInDays(now()->startOfDay());
    }

    public function getBillingPeriodDays(): int
    {
        return (int) $this->billing_period_from->copy()->startOfDay()
            ->diffInDays($this->billing_period_to->copy()->startOfDay()) + 1;
    }

    // SMS Notification Methods
    public function sendNewBillNotification(): bool
    {
        try {
            $smsService = app(SmsNotificationService::class);
            $notification = $smsService->sendNewBillNotification($this);
            return $notification !== null;
        } catch (\Exception $e) {
            \Log::error("Failed to send new bill SMS notification: " . $e->getMessage());
            return false;
        }
    }

    public function sendDueReminder(): bool
    {
        try {
            $smsService = app(SmsNotificationService::class);
            $notification = $smsService->sendDueReminder($this);
            return $notification !== null;
        } catch (\Exception $e) {
            \Log::error("Failed to send due reminder SMS: " . $e->getMessage());
            return false;
        }
    }

    public function sendOverdueAlert(): bool
    {
        try {
            $smsService = app(SmsNotificationService::class);
            $notification = $smsService->sendOverdueAlert($this);
            return $notification !== null;
        } catch (\Exception $e) {
            \Log::error("Failed to send overdue SMS alert: " . $e->getMessage());
            return false;
        }
    }

    public function sendPaymentConfirmation(float $paidAmount, ?Payment $payment = null): bool
    {
        try {
            $smsService = app(SmsNotificationService::class);
            $notification = $smsService->sendPaymentConfirmation($this, $paidAmount, null, $payment);
            return $notification !== null;
        } catch (\Exception $e) {
            \Log::error("Failed to send payment confirmation SMS: " . $e->getMessage());
            return false;
        }
    }

    public function sendLateFeeNotice(float $lateFeeAmount): bool
    {
        try {
            $smsService = app(SmsNotificationService::class);
            $notification = $smsService->sendLateFeeNotice($this, $lateFeeAmount);
            return $notification !== null;
        } catch (\Exception $e) {
            \Log::error("Failed to send late fee SMS notice: " . $e->getMessage());
            return false;
        }
    }
}

<?php

namespace App\Services;

use App\Models\SmsNotification;
use App\Models\SmsWalletEntry;
use App\Models\SystemConfiguration;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Prepaid SMS credit wallet (LKR). Super Admin tops up; each successful send deducts
 * segments × cost_per_segment. Sending is blocked when the balance cannot cover the message.
 */
class SmsWalletService
{
    public const BALANCE_CACHE = 'sms_wallet_balance';

    public const LOW_FLAG_CACHE = 'sms_wallet_low_active';

    public function balance(): float
    {
        $cached = Cache::get(self::BALANCE_CACHE);
        if ($cached !== null) {
            return round((float) $cached, 2);
        }

        $latest = SmsWalletEntry::query()->orderByDesc('id')->value('balance_after');
        $balance = round((float) ($latest ?? 0), 2);
        Cache::forever(self::BALANCE_CACHE, $balance);

        return $balance;
    }

    public function lowThreshold(): float
    {
        $stored = SystemConfiguration::get('sms_wallet_low_threshold');
        if ($stored !== null && $stored !== '') {
            return max(0, round((float) $stored, 2));
        }

        // Default: about 100 segments at the current rate (minimum Rs. 100).
        $rate = (float) config('sms.cost_per_segment', 0.9);

        return max(100, round($rate * 100, 2));
    }

    public function setLowThreshold(float $amount): void
    {
        SystemConfiguration::set(
            'sms_wallet_low_threshold',
            (string) round(max(0, $amount), 2),
            'float',
            'SMS wallet low-balance warning threshold (LKR)'
        );
        $this->refreshLowFlag($this->balance());
    }

    public function costForSegments(int $segments): float
    {
        $segments = max(1, $segments);
        $rate = (float) config('sms.cost_per_segment', 0);

        return round($segments * $rate, 2);
    }

    public function canAfford(int $segments): bool
    {
        return $this->balance() + 0.00001 >= $this->costForSegments($segments);
    }

    public function isEmpty(): bool
    {
        return $this->balance() <= 0;
    }

    public function isLow(): bool
    {
        $balance = $this->balance();

        return $balance > 0 && $balance <= $this->lowThreshold();
    }

    /**
     * Banner / nav should warn when empty or below the low threshold.
     */
    public function needsAttention(): bool
    {
        return $this->isEmpty() || $this->isLow() || (bool) Cache::get(self::LOW_FLAG_CACHE);
    }

    public function statusMessage(): ?string
    {
        if ($this->isEmpty()) {
            return 'SMS wallet balance is Rs. 0.00. No SMS can be sent until a Super Admin tops up credit.';
        }

        if ($this->isLow() || Cache::get(self::LOW_FLAG_CACHE)) {
            return 'SMS wallet balance is low (Rs. '.number_format($this->balance(), 2).'). Top up soon so messages keep sending.';
        }

        return null;
    }

    /**
     * Super Admin top-up. Returns the new ledger row.
     */
    public function topUp(float $amount, User $user, ?string $note = null): SmsWalletEntry
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw new \InvalidArgumentException('Top-up amount must be greater than zero.');
        }

        return DB::transaction(function () use ($amount, $user, $note) {
            $before = $this->lockedBalance();
            $after = round($before + $amount, 2);

            $entry = SmsWalletEntry::create([
                'type' => SmsWalletEntry::TYPE_TOPUP,
                'amount' => $amount,
                'balance_after' => $after,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'note' => $note !== null && trim($note) !== '' ? trim($note) : 'SMS credit top-up',
            ]);

            Cache::forever(self::BALANCE_CACHE, $after);
            $this->refreshLowFlag($after);

            Log::info('SMS wallet topped up', [
                'amount' => $amount,
                'balance_after' => $after,
                'user_id' => $user->id,
            ]);

            return $entry;
        });
    }

    /**
     * Deduct the cost of a successfully sent SMS. Safe to call once per notification.
     */
    public function chargeForSent(SmsNotification $notification): ?SmsWalletEntry
    {
        if (SmsWalletEntry::query()
            ->where('sms_notification_id', $notification->id)
            ->where('type', SmsWalletEntry::TYPE_CHARGE)
            ->exists()) {
            return null;
        }

        $segments = max(1, (int) ($notification->segments ?: 1));
        $rate = $notification->cost_per_segment !== null
            ? (float) $notification->cost_per_segment
            : (float) config('sms.cost_per_segment', 0);
        $cost = round($segments * $rate, 2);

        if ($cost <= 0) {
            return null;
        }

        return DB::transaction(function () use ($notification, $cost, $segments, $rate) {
            if (SmsWalletEntry::query()
                ->where('sms_notification_id', $notification->id)
                ->where('type', SmsWalletEntry::TYPE_CHARGE)
                ->lockForUpdate()
                ->exists()) {
                return null;
            }

            $before = $this->lockedBalance();
            $after = round($before - $cost, 2);

            $entry = SmsWalletEntry::create([
                'type' => SmsWalletEntry::TYPE_CHARGE,
                'amount' => -$cost,
                'balance_after' => $after,
                'sms_notification_id' => $notification->id,
                'note' => 'SMS #'.$notification->id.' · '.$segments.' segment(s) × Rs. '.number_format($rate, 2),
            ]);

            Cache::forever(self::BALANCE_CACHE, $after);
            $this->refreshLowFlag($after, $before);

            return $entry;
        });
    }

    /**
     * After a charge, turn on the low-balance flag when we cross under the threshold.
     * Cleared automatically when a top-up brings the balance back above the threshold.
     */
    private function refreshLowFlag(float $balance, ?float $previous = null): void
    {
        $threshold = $this->lowThreshold();

        if ($balance <= 0 || $balance <= $threshold) {
            $wasOk = $previous === null || $previous > $threshold;
            Cache::forever(self::LOW_FLAG_CACHE, true);
            if ($wasOk) {
                SystemConfiguration::set(
                    'sms_wallet_low_notified_at',
                    now()->toDateTimeString(),
                    'string',
                    'When the SMS wallet last crossed into the low/empty state'
                );
                Log::warning('SMS wallet balance needs attention', [
                    'balance' => $balance,
                    'threshold' => $threshold,
                ]);
            }

            return;
        }

        Cache::forget(self::LOW_FLAG_CACHE);
    }

    private function lockedBalance(): float
    {
        $latest = SmsWalletEntry::query()->orderByDesc('id')->lockForUpdate()->value('balance_after');

        return round((float) ($latest ?? 0), 2);
    }
}

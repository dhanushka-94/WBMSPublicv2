<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SmsWalletEntry extends Model
{
    public const TYPE_TOPUP = 'topup';

    public const TYPE_CHARGE = 'charge';

    public const TYPE_ADJUSTMENT = 'adjustment';

    protected $fillable = [
        'type',
        'amount',
        'balance_after',
        'sms_notification_id',
        'user_id',
        'user_name',
        'note',
    ];

    protected $casts = [
        'amount' => 'float',
        'balance_after' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function smsNotification(): BelongsTo
    {
        return $this->belongsTo(SmsNotification::class);
    }
}

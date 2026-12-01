<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

class MeterReading extends Model
{
    use HasFactory;

    protected $fillable = [
        'water_meter_id',
        'reading_date',
        'current_reading',
        'previous_reading',
        'consumption',
        'reading_type',
        'reader_name',
        'reader_id',
        'notes',
        'is_billable',
        'status',
        'meter_condition',
        'photo_path',
        'gps_latitude',
        'gps_longitude',
        'submitted_via',
        'offline_timestamp'
    ];

    protected $casts = [
        'reading_date' => 'date',
        'current_reading' => 'decimal:2',
        'previous_reading' => 'decimal:2',
        'consumption' => 'decimal:2',
        'is_billable' => 'boolean',
        'gps_latitude' => 'decimal:8',
        'gps_longitude' => 'decimal:8',
        'offline_timestamp' => 'datetime'
    ];

    // Relationships
    public function waterMeter(): BelongsTo
    {
        return $this->belongsTo(WaterMeter::class);
    }

    public function customer(): HasOneThrough
    {
        return $this->hasOneThrough(Customer::class, WaterMeter::class, 'id', 'id', 'water_meter_id', 'customer_id');
    }

    public function reader(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'reader_id');
    }

    public function bill(): HasOne
    {
        return $this->hasOne(Bill::class);
    }

    // Scopes
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeVerified($query)
    {
        return $query->where('status', 'verified');
    }

    public function scopeBilled($query)
    {
        return $query->where('status', 'billed');
    }

    public function scopeBillable($query)
    {
        return $query->where('is_billable', true);
    }

    public function scopeByReadingType($query, $type)
    {
        return $query->where('reading_type', $type);
    }

    public function scopeInDateRange($query, $from, $to)
    {
        return $query->whereBetween('reading_date', [$from, $to]);
    }

    // Model Events
    protected static function boot()
    {
        parent::boot();

        static::saving(function ($reading) {
            $reading->calculateConsumption();
        });

        static::saved(function ($reading) {
            $reading->updateMeterCurrentReading();
        });
    }

    // Helper methods
    public function calculateConsumption(): void
    {
        if ($this->previous_reading !== null) {
            $consumption = $this->current_reading - $this->previous_reading;
            $this->consumption = max(0, $consumption); // Ensure non-negative consumption
        } else {
            // If no previous reading, get it from the previous record
            $previousReading = $this->waterMeter
                ->meterReadings()
                ->where('reading_date', '<', $this->reading_date)
                ->latest('reading_date')
                ->first();

            if ($previousReading) {
                $this->previous_reading = $previousReading->current_reading;
                $consumption = $this->current_reading - $this->previous_reading;
                $this->consumption = max(0, $consumption);
            } else {
                // First reading for this meter
                $this->previous_reading = $this->waterMeter->initial_reading;
                $consumption = $this->current_reading - $this->previous_reading;
                $this->consumption = max(0, $consumption);
            }
        }
    }

    protected function updateMeterCurrentReading(): void
    {
        if ($this->waterMeter) {
            $this->waterMeter->updateCurrentReading($this->current_reading);
        }
    }

    public function verify(): bool
    {
        $this->status = 'verified';
        return $this->save();
    }

    public static function monthlyLimitMessage(int $waterMeterId, $readingDate, ?int $exceptId = null): ?string
    {
        if (!SystemConfiguration::oneReadingPerMonth()) {
            return null;
        }

        $date = \Carbon\Carbon::parse($readingDate);
        $exists = static::query()
            ->where('water_meter_id', $waterMeterId)
            ->whereYear('reading_date', $date->year)
            ->whereMonth('reading_date', $date->month)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->exists();

        if (!$exists) {
            return null;
        }

        return 'This meter already has a reading for '.$date->format('F Y').'. Only one reading is allowed each month.';
    }

    /**
     * Months with no reading on this meter, counted from the meter's first reading up to the
     * month before $beforeDate. Returns the first day of each missing month, oldest first.
     */
    public static function missedMonths(int $waterMeterId, $beforeDate, ?int $exceptId = null): array
    {
        $limit = \Carbon\Carbon::parse($beforeDate)->startOfMonth();

        $firstDate = static::query()
            ->where('water_meter_id', $waterMeterId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->min('reading_date');
        if (!$firstDate) {
            return [];
        }

        $first = \Carbon\Carbon::parse($firstDate)->startOfMonth();
        if ($first->greaterThanOrEqualTo($limit)) {
            return [];
        }

        $monthsWithReadings = static::query()
            ->where('water_meter_id', $waterMeterId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->where('reading_date', '>=', $first->toDateString())
            ->where('reading_date', '<', $limit->toDateString())
            ->pluck('reading_date')
            ->map(fn ($d) => \Carbon\Carbon::parse($d)->format('Y-m'))
            ->unique()
            ->flip();

        $missed = [];
        for ($month = $first->copy()->addMonth(); $month->lessThan($limit); $month->addMonth()) {
            if (!$monthsWithReadings->has($month->format('Y-m'))) {
                $missed[] = $month->copy();
            }
        }

        return $missed;
    }

    /**
     * Missed months for many meters in one query: [water_meter_id => ['Y-m', ...]] with only
     * meters that have at least one missed month. Counts up to the month before $beforeDate
     * (default: this month).
     */
    public static function missedMonthsForMeters(array $waterMeterIds, $beforeDate = null): array
    {
        if ($waterMeterIds === []) {
            return [];
        }

        $limit = \Carbon\Carbon::parse($beforeDate ?? now())->startOfMonth();

        $monthsByMeter = [];
        foreach (array_chunk($waterMeterIds, 1000) as $chunk) {
            $rows = static::query()
                ->whereIn('water_meter_id', $chunk)
                ->where('reading_date', '<', $limit->toDateString())
                ->selectRaw("water_meter_id, DATE_FORMAT(reading_date, '%Y-%m') as ym")
                ->groupBy('water_meter_id', 'ym')
                ->get();

            foreach ($rows as $row) {
                $monthsByMeter[$row->water_meter_id][$row->ym] = true;
            }
        }

        $result = [];
        foreach ($monthsByMeter as $meterId => $months) {
            $first = \Carbon\Carbon::createFromFormat('!Y-m', min(array_keys($months)));
            $missed = [];
            for ($month = $first->copy()->addMonth(); $month->lessThan($limit); $month->addMonth()) {
                if (!isset($months[$month->format('Y-m')])) {
                    $missed[] = $month->format('Y-m');
                }
            }
            if ($missed !== []) {
                $result[$meterId] = $missed;
            }
        }

        return $result;
    }

    /**
     * A new reading cannot be added while an earlier month on this meter is still missing.
     * The earliest missing month must be entered (back-dated) first. Returns null when the
     * reading may be added.
     */
    public static function missedMonthMessage(int $waterMeterId, $readingDate, ?int $exceptId = null): ?string
    {
        $missed = static::missedMonths($waterMeterId, $readingDate, $exceptId);
        if ($missed === []) {
            return null;
        }

        $thisMonth = \Carbon\Carbon::parse($readingDate)->startOfMonth();

        return 'No reading was recorded for '.$missed[0]->format('F Y').' on this meter. Enter the '.$missed[0]->format('F Y').' reading first (back-dated), then add '.$thisMonth->format('F Y').'.';
    }

    /**
     * Moving a reading out of its month must not leave that month empty while the meter
     * has readings both before and after it. Returns null when the move is allowed.
     */
    public static function vacatedMonthMessage(int $waterMeterId, $oldDate, int $exceptId): ?string
    {
        $month = \Carbon\Carbon::parse($oldDate)->startOfMonth();

        $others = static::query()
            ->where('water_meter_id', $waterMeterId)
            ->where('id', '!=', $exceptId)
            ->pluck('reading_date')
            ->map(fn ($d) => \Carbon\Carbon::parse($d)->startOfMonth());

        if ($others->contains(fn ($m) => $m->equalTo($month))) {
            return null;
        }

        $hasBefore = $others->contains(fn ($m) => $m->lessThan($month));
        $hasAfter = $others->contains(fn ($m) => $m->greaterThan($month));

        if ($hasBefore && $hasAfter) {
            return 'This is the only reading for '.$month->format('F Y').' on this meter, and later months are recorded. Moving it would leave '.$month->format('F Y').' missing.';
        }

        return null;
    }

    public function markAsBilled(): bool
    {
        $this->status = 'billed';
        return $this->save();
    }

    public function isEstimated(): bool
    {
        return $this->reading_type === 'estimated';
    }

    public function isActual(): bool
    {
        return $this->reading_type === 'actual';
    }

    public function getConsumptionInLiters(): float
    {
        // Assuming readings are in cubic meters, convert to liters
        return $this->consumption * 1000;
    }

    public function getConsumptionForPeriod(): float
    {
        // Apply meter multiplier if needed
        return $this->consumption * ($this->waterMeter->multiplier ?? 1);
    }
}

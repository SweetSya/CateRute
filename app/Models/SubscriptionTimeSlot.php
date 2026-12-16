<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\SubscriptionTimeSlotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $subscription_id
 * @property int $time_slot_id
 * @property int $portions
 * @property int $total_days
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'subscription_id',
    'time_slot_id',
    'portions',
    'total_days',
    'start_date',
    'end_date',
    'is_active',
])]
class SubscriptionTimeSlot extends Model
{
    /** @use HasFactory<SubscriptionTimeSlotFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'subscription_id' => 'integer',
            'time_slot_id' => 'integer',
            'portions' => 'integer',
            'total_days' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Subscription, $this>
     */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(Subscription::class);
    }

    /**
     * @return BelongsTo<TimeSlot, $this>
     */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * @return HasMany<SubscriptionSkip, $this>
     */
    public function skips(): HasMany
    {
        return $this->hasMany(SubscriptionSkip::class);
    }
}

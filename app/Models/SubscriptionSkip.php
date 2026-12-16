<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\SubscriptionSkipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $subscription_id
 * @property int $subscription_time_slot_id
 * @property int $customer_id
 * @property Carbon $skip_date
 * @property string|null $reason
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'subscription_id',
    'subscription_time_slot_id',
    'customer_id',
    'skip_date',
    'reason',
    'created_by',
])]
class SubscriptionSkip extends Model
{
    /** @use HasFactory<SubscriptionSkipFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'subscription_id' => 'integer',
            'subscription_time_slot_id' => 'integer',
            'customer_id' => 'integer',
            'skip_date' => 'date',
            'created_by' => 'integer',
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
     * @return BelongsTo<SubscriptionTimeSlot, $this>
     */
    public function subscriptionTimeSlot(): BelongsTo
    {
        return $this->belongsTo(SubscriptionTimeSlot::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

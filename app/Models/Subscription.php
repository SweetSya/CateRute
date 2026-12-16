<?php

namespace App\Models;

use App\Enums\SubscriptionStatus;
use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\SubscriptionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $customer_id
 * @property int|null $subscription_plan_id
 * @property int $total_days
 * @property array<int, int> $operating_days
 * @property Carbon $start_date
 * @property Carbon $end_date
 * @property SubscriptionStatus $status
 * @property string|null $notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'customer_id',
    'subscription_plan_id',
    'total_days',
    'operating_days',
    'start_date',
    'end_date',
    'status',
    'notes',
])]
class Subscription extends Model
{
    /** @use HasFactory<SubscriptionFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => SubscriptionStatus::Active->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'customer_id' => 'integer',
            'subscription_plan_id' => 'integer',
            'total_days' => 'integer',
            'operating_days' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
            'status' => SubscriptionStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<SubscriptionPlan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /**
     * @return HasMany<SubscriptionTimeSlot, $this>
     */
    public function timeSlots(): HasMany
    {
        return $this->hasMany(SubscriptionTimeSlot::class);
    }

    /**
     * @return HasMany<SubscriptionSkip, $this>
     */
    public function skips(): HasMany
    {
        return $this->hasMany(SubscriptionSkip::class);
    }
}

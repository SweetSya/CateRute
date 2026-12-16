<?php

namespace App\Models;

use App\Enums\DeliverySourceType;
use App\Enums\DeliveryStatus;
use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\DeliveryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $dispatch_batch_id
 * @property int|null $dispatch_zone_id
 * @property int $customer_id
 * @property DeliverySourceType $source_type
 * @property int|null $subscription_id
 * @property int|null $subscription_time_slot_id
 * @property int|null $daily_order_id
 * @property int $time_slot_id
 * @property Carbon $delivery_date
 * @property int|null $sequence_number
 * @property string|null $polar_angle_deg
 * @property string|null $distance_from_prev_km
 * @property string|null $menu_name_snapshot
 * @property int $portions
 * @property bool $is_standard_menu
 * @property array<int, string>|null $dietary_tags_snapshot
 * @property string|null $dietary_notes_snapshot
 * @property string $customer_name_snapshot
 * @property string $customer_phone_snapshot
 * @property string $address_snapshot
 * @property string|null $short_address_snapshot
 * @property string|null $landmark_snapshot
 * @property string $latitude
 * @property string $longitude
 * @property DeliveryStatus $status
 * @property Carbon|null $delivered_at
 * @property int|null $delivered_by
 * @property string|null $delivery_notes
 * @property string|null $proof_photo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'dispatch_batch_id',
    'dispatch_zone_id',
    'customer_id',
    'source_type',
    'subscription_id',
    'subscription_time_slot_id',
    'daily_order_id',
    'time_slot_id',
    'delivery_date',
    'sequence_number',
    'polar_angle_deg',
    'distance_from_prev_km',
    'menu_name_snapshot',
    'portions',
    'is_standard_menu',
    'dietary_tags_snapshot',
    'dietary_notes_snapshot',
    'customer_name_snapshot',
    'customer_phone_snapshot',
    'address_snapshot',
    'short_address_snapshot',
    'landmark_snapshot',
    'latitude',
    'longitude',
    'status',
    'delivered_at',
    'delivered_by',
    'delivery_notes',
    'proof_photo_path',
])]
class Delivery extends Model
{
    /** @use HasFactory<DeliveryFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'portions' => 1,
        'is_standard_menu' => true,
        'status' => DeliveryStatus::Scheduled->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'dispatch_batch_id' => 'integer',
            'dispatch_zone_id' => 'integer',
            'customer_id' => 'integer',
            'source_type' => DeliverySourceType::class,
            'subscription_id' => 'integer',
            'subscription_time_slot_id' => 'integer',
            'daily_order_id' => 'integer',
            'time_slot_id' => 'integer',
            'delivery_date' => 'date',
            'sequence_number' => 'integer',
            'polar_angle_deg' => 'decimal:2',
            'distance_from_prev_km' => 'decimal:2',
            'portions' => 'integer',
            'is_standard_menu' => 'boolean',
            'dietary_tags_snapshot' => 'array',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'status' => DeliveryStatus::class,
            'delivered_at' => 'datetime',
            'delivered_by' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DispatchBatch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(DispatchBatch::class, 'dispatch_batch_id');
    }

    /**
     * @return BelongsTo<DispatchZone, $this>
     */
    public function zone(): BelongsTo
    {
        return $this->belongsTo(DispatchZone::class, 'dispatch_zone_id');
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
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
     * @return BelongsTo<DailyOrder, $this>
     */
    public function dailyOrder(): BelongsTo
    {
        return $this->belongsTo(DailyOrder::class);
    }

    /**
     * @return BelongsTo<TimeSlot, $this>
     */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deliveredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }
}

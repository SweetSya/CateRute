<?php

namespace App\Models;

use App\Enums\KitchenOrderMode;
use App\Enums\LabelFormat;
use Database\Factories\KitchenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property KitchenOrderMode $order_mode
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $logo_path
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $timezone
 * @property string $cutoff_time
 * @property int $default_max_boxes_per_zone
 * @property int $default_max_stops_per_zone
 * @property string $default_max_cluster_radius_km
 * @property LabelFormat $default_label_format
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'name',
    'slug',
    'order_mode',
    'phone',
    'address',
    'logo_path',
    'latitude',
    'longitude',
    'timezone',
    'cutoff_time',
    'default_max_boxes_per_zone',
    'default_max_stops_per_zone',
    'default_max_cluster_radius_km',
    'default_label_format',
    'is_active',
])]
class Kitchen extends Model
{
    /** @use HasFactory<KitchenFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'order_mode' => KitchenOrderMode::Hybrid->value,
        'timezone' => 'Asia/Jakarta',
        'cutoff_time' => '20:00:00',
        'default_max_boxes_per_zone' => 20,
        'default_max_stops_per_zone' => 15,
        'default_max_cluster_radius_km' => 5.00,
        'default_label_format' => LabelFormat::Thermal58->value,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'order_mode' => KitchenOrderMode::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'default_max_boxes_per_zone' => 'integer',
            'default_max_stops_per_zone' => 'integer',
            'default_max_cluster_radius_km' => 'decimal:2',
            'default_label_format' => LabelFormat::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<TimeSlot, $this>
     */
    public function timeSlots(): HasMany
    {
        return $this->hasMany(TimeSlot::class);
    }

    /**
     * @return HasMany<DietaryTag, $this>
     */
    public function dietaryTags(): HasMany
    {
        return $this->hasMany(DietaryTag::class);
    }

    /**
     * @return HasMany<SubscriptionPlan, $this>
     */
    public function subscriptionPlans(): HasMany
    {
        return $this->hasMany(SubscriptionPlan::class);
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /**
     * @return HasMany<DailyOrder, $this>
     */
    public function dailyOrders(): HasMany
    {
        return $this->hasMany(DailyOrder::class);
    }

    /**
     * @return HasMany<DispatchBatch, $this>
     */
    public function dispatchBatches(): HasMany
    {
        return $this->hasMany(DispatchBatch::class);
    }
}

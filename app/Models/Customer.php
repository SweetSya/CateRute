<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property string $name
 * @property string $phone
 * @property string $address
 * @property string|null $short_address
 * @property string|null $landmark
 * @property string $latitude
 * @property string $longitude
 * @property string|null $raw_maps_url
 * @property string|null $dietary_notes
 * @property bool $is_vip
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'kitchen_id',
    'name',
    'phone',
    'address',
    'short_address',
    'landmark',
    'latitude',
    'longitude',
    'raw_maps_url',
    'dietary_notes',
    'is_vip',
    'is_active',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use BelongsToKitchen, HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'is_vip' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<DietaryTag, $this>
     */
    public function dietaryTags(): BelongsToMany
    {
        return $this->belongsToMany(DietaryTag::class, 'customer_dietary_tag')
            ->withPivot('kitchen_id');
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
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}

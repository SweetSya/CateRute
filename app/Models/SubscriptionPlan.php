<?php

namespace App\Models;

use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\SubscriptionPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property string $name
 * @property int $total_days
 * @property array<int, int> $default_operating_days
 * @property int $default_portions
 * @property int $price
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'name',
    'total_days',
    'default_operating_days',
    'default_portions',
    'price',
    'is_active',
])]
class SubscriptionPlan extends Model
{
    /** @use HasFactory<SubscriptionPlanFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'total_days' => 'integer',
            'default_operating_days' => 'array',
            'default_portions' => 'integer',
            'price' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Subscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}

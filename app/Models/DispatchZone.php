<?php

namespace App\Models;

use App\Enums\DispatchZoneStatus;
use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\DispatchZoneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $dispatch_batch_id
 * @property int|null $courier_id
 * @property int $zone_number
 * @property string $zone_code
 * @property int $total_stops
 * @property int $total_boxes
 * @property int $delivered_stops
 * @property string|null $estimated_distance_km
 * @property bool $is_manually_adjusted
 * @property DispatchZoneStatus $status
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'dispatch_batch_id',
    'courier_id',
    'zone_number',
    'zone_code',
    'total_stops',
    'total_boxes',
    'delivered_stops',
    'estimated_distance_km',
    'is_manually_adjusted',
    'status',
    'started_at',
    'completed_at',
])]
class DispatchZone extends Model
{
    /** @use HasFactory<DispatchZoneFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'total_stops' => 0,
        'total_boxes' => 0,
        'delivered_stops' => 0,
        'is_manually_adjusted' => false,
        'status' => DispatchZoneStatus::Pending->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'dispatch_batch_id' => 'integer',
            'courier_id' => 'integer',
            'zone_number' => 'integer',
            'total_stops' => 'integer',
            'total_boxes' => 'integer',
            'delivered_stops' => 'integer',
            'estimated_distance_km' => 'decimal:2',
            'is_manually_adjusted' => 'boolean',
            'status' => DispatchZoneStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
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
     * @return BelongsTo<User, $this>
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class)->orderBy('sequence_number');
    }
}

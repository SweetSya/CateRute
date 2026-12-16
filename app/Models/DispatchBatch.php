<?php

namespace App\Models;

use App\Enums\DispatchBatchStatus;
use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\DispatchBatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $time_slot_id
 * @property Carbon $dispatch_date
 * @property DispatchBatchStatus $status
 * @property string $hub_latitude
 * @property string $hub_longitude
 * @property int $max_boxes_per_zone
 * @property int $max_stops_per_zone
 * @property string $max_cluster_radius_km
 * @property int $total_zones
 * @property int $total_stops
 * @property int $total_boxes
 * @property Carbon|null $generated_at
 * @property Carbon|null $locked_at
 * @property int|null $locked_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'time_slot_id',
    'dispatch_date',
    'status',
    'hub_latitude',
    'hub_longitude',
    'max_boxes_per_zone',
    'max_stops_per_zone',
    'max_cluster_radius_km',
    'total_zones',
    'total_stops',
    'total_boxes',
    'generated_at',
    'locked_at',
    'locked_by',
])]
class DispatchBatch extends Model
{
    /** @use HasFactory<DispatchBatchFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => DispatchBatchStatus::Draft->value,
        'total_zones' => 0,
        'total_stops' => 0,
        'total_boxes' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'time_slot_id' => 'integer',
            'dispatch_date' => 'date',
            'status' => DispatchBatchStatus::class,
            'hub_latitude' => 'decimal:7',
            'hub_longitude' => 'decimal:7',
            'max_boxes_per_zone' => 'integer',
            'max_stops_per_zone' => 'integer',
            'max_cluster_radius_km' => 'decimal:2',
            'total_zones' => 'integer',
            'total_stops' => 'integer',
            'total_boxes' => 'integer',
            'generated_at' => 'datetime',
            'locked_at' => 'datetime',
            'locked_by' => 'integer',
        ];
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
    public function lockedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'locked_by');
    }

    /**
     * @return HasMany<DispatchZone, $this>
     */
    public function zones(): HasMany
    {
        return $this->hasMany(DispatchZone::class)->orderBy('zone_number');
    }

    /**
     * @return HasMany<Delivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(Delivery::class);
    }
}

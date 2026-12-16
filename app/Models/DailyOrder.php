<?php

namespace App\Models;

use App\Enums\DailyOrderStatus;
use App\Models\Concerns\BelongsToKitchen;
use Database\Factories\DailyOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property int $customer_id
 * @property int $time_slot_id
 * @property Carbon $order_date
 * @property string|null $order_number
 * @property string|null $menu_name
 * @property int $portions
 * @property string|null $dietary_notes
 * @property string|null $address_override
 * @property string|null $short_address_override
 * @property string|null $landmark_override
 * @property string|null $latitude_override
 * @property string|null $longitude_override
 * @property int $total_price
 * @property DailyOrderStatus $status
 * @property string|null $notes
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kitchen_id',
    'customer_id',
    'time_slot_id',
    'order_date',
    'order_number',
    'menu_name',
    'portions',
    'dietary_notes',
    'address_override',
    'short_address_override',
    'landmark_override',
    'latitude_override',
    'longitude_override',
    'total_price',
    'status',
    'notes',
    'created_by',
])]
class DailyOrder extends Model
{
    /** @use HasFactory<DailyOrderFactory> */
    use BelongsToKitchen, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'portions' => 1,
        'total_price' => 0,
        'status' => DailyOrderStatus::Confirmed->value,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'customer_id' => 'integer',
            'time_slot_id' => 'integer',
            'order_date' => 'date',
            'portions' => 'integer',
            'latitude_override' => 'decimal:7',
            'longitude_override' => 'decimal:7',
            'total_price' => 'integer',
            'status' => DailyOrderStatus::class,
            'created_by' => 'integer',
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
     * @return BelongsTo<TimeSlot, $this>
     */
    public function timeSlot(): BelongsTo
    {
        return $this->belongsTo(TimeSlot::class);
    }

    /**
     * @return BelongsToMany<DietaryTag, $this>
     */
    public function dietaryTags(): BelongsToMany
    {
        return $this->belongsToMany(DietaryTag::class, 'daily_order_dietary_tag')
            ->withPivot('kitchen_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

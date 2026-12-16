<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $kitchen_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property string|null $courier_code
 * @property int|null $max_boxes_override
 * @property int|null $max_stops_override
 * @property bool $is_active
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Kitchen|null $kitchen
 */
#[Fillable([
    'kitchen_id',
    'name',
    'email',
    'phone',
    'password',
    'role',
    'courier_code',
    'max_boxes_override',
    'max_stops_override',
    'is_active',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => UserRole::Admin->value,
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_id' => 'integer',
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'max_boxes_override' => 'integer',
            'max_stops_override' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Kitchen, $this>
     */
    public function kitchen(): BelongsTo
    {
        return $this->belongsTo(Kitchen::class);
    }

    /**
     * @return HasMany<DispatchZone, $this>
     */
    public function assignedZones(): HasMany
    {
        return $this->hasMany(DispatchZone::class, 'courier_id');
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function forKitchen(Builder $query, int $kitchenId): void
    {
        $query->where('kitchen_id', $kitchenId);
    }

    /**
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function couriers(Builder $query): void
    {
        $query->where('role', UserRole::Courier->value)->where('is_active', true);
    }

    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isCourier(): bool
    {
        return $this->role === UserRole::Courier;
    }

    public function isManager(): bool
    {
        return $this->role->isManager();
    }
}

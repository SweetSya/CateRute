<?php

namespace App\Models\Concerns;

use App\Models\Kitchen;
use App\Services\Reusable\TenantContextService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Enforces strict multi-tenant kitchen_id isolation on Eloquent models.
 *
 * @property int $kitchen_id
 */
trait BelongsToKitchen
{
    public static function bootBelongsToKitchen(): void
    {
        static::addGlobalScope('kitchen', function (Builder $builder): void {
            $kitchenId = TenantContextService::resolveKitchenId();

            if ($kitchenId !== null) {
                $builder->where($builder->getModel()->qualifyColumn('kitchen_id'), $kitchenId);
            }
        });

        static::creating(function (Model $model): void {
            if (empty($model->getAttribute('kitchen_id'))) {
                $kitchenId = TenantContextService::resolveKitchenId();

                if ($kitchenId !== null) {
                    $model->setAttribute('kitchen_id', $kitchenId);
                }
            }
        });

        static::updating(function (Model $model): void {
            if ($model->isDirty('kitchen_id') && $model->getOriginal('kitchen_id') !== null) {
                throw new LogicException('Changing kitchen_id on an existing tenant record is not permitted.');
            }
        });
    }

    /**
     * @return BelongsTo<Kitchen, $this>
     */
    public function kitchen(): BelongsTo
    {
        return $this->belongsTo(Kitchen::class);
    }
}

<?php

namespace App\Services\Domain;

use App\Enums\DailyOrderStatus;
use App\Models\DailyOrder;
use App\Models\User;
use App\Services\Reusable\TenantContextService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DailyOrderService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * @param  array{order_date?: string|null, time_slot_id?: int|null, status?: string|null, search?: string|null}  $filters
     * @return LengthAwarePaginator<int, DailyOrder>
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = DailyOrder::query()
            ->with(['customer', 'timeSlot', 'dietaryTags']);

        if (! empty($filters['order_date'])) {
            $query->whereDate('order_date', (string) $filters['order_date']);
        }

        if (! empty($filters['time_slot_id'])) {
            $query->where('time_slot_id', (int) $filters['time_slot_id']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('order_number', 'like', "%{$search}%")
                    ->orWhere('menu_name', 'like', "%{$search}%")
                    ->orWhereHas('customer', function (Builder $customerQuery) use ($search): void {
                        $customerQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        return $query
            ->orderByDesc('order_date')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): DailyOrder
    {
        $kitchenId = $this->tenantContext->kitchenId();
        $tagIds = $this->extractTagIds($data);
        $orderDate = Carbon::parse((string) $data['order_date']);

        return DB::transaction(function () use ($data, $tagIds, $kitchenId, $orderDate, $actor): DailyOrder {
            $orderNumber = ! empty($data['order_number'])
                ? trim((string) $data['order_number'])
                : $this->generateOrderNumber($kitchenId, $orderDate);

            $order = DailyOrder::query()->create([
                'kitchen_id' => $kitchenId,
                'customer_id' => (int) $data['customer_id'],
                'time_slot_id' => (int) $data['time_slot_id'],
                'order_date' => $orderDate->toDateString(),
                'order_number' => $orderNumber,
                'menu_name' => $data['menu_name'] ?? null,
                'portions' => (int) ($data['portions'] ?? 1),
                'dietary_notes' => $data['dietary_notes'] ?? null,
                'address_override' => $data['address_override'] ?? null,
                'short_address_override' => $data['short_address_override'] ?? null,
                'landmark_override' => $data['landmark_override'] ?? null,
                'latitude_override' => $data['latitude_override'] ?? null,
                'longitude_override' => $data['longitude_override'] ?? null,
                'total_price' => (int) ($data['total_price'] ?? 0),
                'status' => $data['status'] ?? DailyOrderStatus::Confirmed->value,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            if ($tagIds !== []) {
                $order->dietaryTags()->sync($this->pivotWithKitchen($tagIds, $kitchenId));
            }

            return $order->load(['customer', 'timeSlot', 'dietaryTags']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(DailyOrder $order, array $data): DailyOrder
    {
        $kitchenId = $this->tenantContext->kitchenId();
        $hasTags = array_key_exists('dietary_tag_ids', $data);
        $tagIds = $this->extractTagIds($data);

        unset($data['kitchen_id'], $data['created_by']);

        return DB::transaction(function () use ($order, $data, $hasTags, $tagIds, $kitchenId): DailyOrder {
            $order->update($data);

            if ($hasTags) {
                $order->dietaryTags()->sync($this->pivotWithKitchen($tagIds, $kitchenId));
            }

            return $order->refresh()->load(['customer', 'timeSlot', 'dietaryTags']);
        });
    }

    public function delete(DailyOrder $order): void
    {
        $order->delete();
    }

    private function generateOrderNumber(int $kitchenId, Carbon $date): string
    {
        $prefix = 'ORD-'.$date->format('Ymd').'-';
        $count = DailyOrder::query()
            ->where('kitchen_id', $kitchenId)
            ->whereDate('order_date', $date->toDateString())
            ->count();

        $sequence = $count + 1;

        while (DailyOrder::query()
            ->where('kitchen_id', $kitchenId)
            ->where('order_number', $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT))
            ->exists()) {
            $sequence++;
        }

        return $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function extractTagIds(array &$data): array
    {
        $raw = $data['dietary_tag_ids'] ?? [];
        unset($data['dietary_tag_ids']);

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $raw)));
    }

    /**
     * @param  array<int, int>  $tagIds
     * @return array<int, array{kitchen_id: int}>
     */
    private function pivotWithKitchen(array $tagIds, int $kitchenId): array
    {
        $pivot = [];

        foreach ($tagIds as $tagId) {
            $pivot[$tagId] = ['kitchen_id' => $kitchenId];
        }

        return $pivot;
    }
}

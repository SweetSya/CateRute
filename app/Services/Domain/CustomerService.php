<?php

namespace App\Services\Domain;

use App\Models\Customer;
use App\Services\Reusable\TenantContextService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * @param  array{search?: string|null, is_active?: bool|null, is_vip?: bool|null}  $filters
     * @return LengthAwarePaginator<int, Customer>
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Customer::query()
            ->with(['dietaryTags'])
            ->withCount(['subscriptions', 'dailyOrders']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('landmark', 'like', "%{$search}%");
            });
        }

        if (array_key_exists('is_active', $filters) && $filters['is_active'] !== null) {
            $query->where('is_active', $filters['is_active']);
        }

        if (array_key_exists('is_vip', $filters) && $filters['is_vip'] !== null) {
            $query->where('is_vip', $filters['is_vip']);
        }

        return $query
            ->orderByDesc('is_vip')
            ->orderBy('name')
            ->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Customer
    {
        $kitchenId = $this->tenantContext->kitchenId();
        $tagIds = $this->extractTagIds($data);
        $payload = $this->normalizePayload($data);
        $payload['kitchen_id'] = $kitchenId;

        return DB::transaction(function () use ($payload, $tagIds, $kitchenId): Customer {
            $customer = Customer::query()->create($payload);

            if ($tagIds !== []) {
                $customer->dietaryTags()->sync($this->pivotWithKitchen($tagIds, $kitchenId));
            }

            return $customer->load(['dietaryTags'])->loadCount(['subscriptions', 'dailyOrders']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Customer $customer, array $data): Customer
    {
        $kitchenId = $this->tenantContext->kitchenId();
        $hasTags = array_key_exists('dietary_tag_ids', $data);
        $tagIds = $this->extractTagIds($data);
        $payload = $this->normalizePayload($data);
        unset($payload['kitchen_id']);

        return DB::transaction(function () use ($customer, $payload, $hasTags, $tagIds, $kitchenId): Customer {
            $customer->update($payload);

            if ($hasTags) {
                $customer->dietaryTags()->sync($this->pivotWithKitchen($tagIds, $kitchenId));
            }

            return $customer->refresh()->load(['dietaryTags'])->loadCount(['subscriptions', 'dailyOrders']);
        });
    }

    public function delete(Customer $customer): void
    {
        $customer->delete();
    }

    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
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
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizePayload(array $data): array
    {
        if (isset($data['phone']) && is_string($data['phone'])) {
            $data['phone'] = $this->normalizePhone($data['phone']);
        }

        if (empty($data['short_address']) && isset($data['address']) && is_string($data['address'])) {
            $data['short_address'] = mb_substr(trim($data['address']), 0, 120);
        }

        return $data;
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

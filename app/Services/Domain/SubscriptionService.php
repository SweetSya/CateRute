<?php

namespace App\Services\Domain;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionSkip;
use App\Models\SubscriptionTimeSlot;
use App\Models\User;
use App\Services\Reusable\TenantContextService;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubscriptionService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * @param  array{search?: string|null, status?: string|null, customer_id?: int|null}  $filters
     * @return LengthAwarePaginator<int, Subscription>
     */
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Subscription::query()
            ->with(['customer', 'plan', 'timeSlots.timeSlot', 'skips']);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->whereHas('customer', function (Builder $builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }

        return $query
            ->orderByDesc('created_at')
            ->paginate($perPage);
    }

    /**
     * Calculate exact end date by advancing operating days while excluding skip dates.
     *
     * @param  array<int, int>  $operatingDays
     * @param  array<int, string>  $skipDates
     */
    public function calculateEndDate(
        CarbonInterface $startDate,
        int $totalDays,
        array $operatingDays,
        array $skipDates = [],
    ): Carbon {
        $validOperatingDays = array_values(array_unique(array_filter(
            array_map(static fn (mixed $d): int => (int) $d, $operatingDays),
            static fn (int $d): bool => $d >= 1 && $d <= 7,
        )));

        $cursor = Carbon::instance($startDate)->startOfDay();

        if ($validOperatingDays === [] || $totalDays <= 0) {
            return $cursor;
        }

        $skipLookup = array_flip($skipDates);
        $counted = 0;
        $safety = 0;

        while ($counted < $totalDays && $safety < 1500) {
            $safety++;
            $dateStr = $cursor->toDateString();

            if (in_array($cursor->dayOfWeekIso, $validOperatingDays, true) && ! isset($skipLookup[$dateStr])) {
                $counted++;

                if ($counted === $totalDays) {
                    return $cursor;
                }
            }

            $cursor->addDay();
        }

        return $cursor;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Subscription
    {
        $kitchenId = $this->tenantContext->kitchenId();

        /** @var array<int, array{time_slot_id: int, portions: int}> $slotItems */
        $slotItems = $data['time_slots'];
        /** @var array<int, int> $operatingDays */
        $operatingDays = array_values(array_unique(array_map('intval', $data['operating_days'])));
        sort($operatingDays);

        $startDate = Carbon::parse((string) $data['start_date'])->startOfDay();
        $totalDays = (int) $data['total_days'];
        $endDate = $this->calculateEndDate($startDate, $totalDays, $operatingDays);

        return DB::transaction(function () use ($data, $kitchenId, $slotItems, $operatingDays, $startDate, $totalDays, $endDate): Subscription {
            $subscription = Subscription::query()->create([
                'kitchen_id' => $kitchenId,
                'customer_id' => (int) $data['customer_id'],
                'subscription_plan_id' => isset($data['subscription_plan_id']) ? (int) $data['subscription_plan_id'] : null,
                'total_days' => $totalDays,
                'operating_days' => $operatingDays,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => $data['status'] ?? SubscriptionStatus::Active->value,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($slotItems as $slotItem) {
                SubscriptionTimeSlot::query()->create([
                    'kitchen_id' => $kitchenId,
                    'subscription_id' => $subscription->id,
                    'time_slot_id' => (int) $slotItem['time_slot_id'],
                    'portions' => (int) $slotItem['portions'],
                    'total_days' => $totalDays,
                    'start_date' => $startDate->toDateString(),
                    'end_date' => $endDate->toDateString(),
                    'is_active' => true,
                ]);
            }

            return $subscription->load(['customer', 'plan', 'timeSlots.timeSlot', 'skips']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Subscription $subscription, array $data): Subscription
    {
        $kitchenId = $this->tenantContext->kitchenId();

        /** @var array<int, array{time_slot_id: int, portions: int}> $slotItems */
        $slotItems = $data['time_slots'];
        /** @var array<int, int> $operatingDays */
        $operatingDays = array_values(array_unique(array_map('intval', $data['operating_days'])));
        sort($operatingDays);

        $startDate = Carbon::parse((string) $data['start_date'])->startOfDay();
        $totalDays = (int) $data['total_days'];

        return DB::transaction(function () use ($subscription, $data, $kitchenId, $slotItems, $operatingDays, $startDate, $totalDays): Subscription {
            $subscription->update([
                'customer_id' => (int) $data['customer_id'],
                'subscription_plan_id' => isset($data['subscription_plan_id']) ? (int) $data['subscription_plan_id'] : null,
                'total_days' => $totalDays,
                'operating_days' => $operatingDays,
                'start_date' => $startDate->toDateString(),
                'status' => $data['status'] ?? $subscription->status->value,
                'notes' => $data['notes'] ?? null,
            ]);

            $incomingTimeSlotIds = array_map(static fn (array $item): int => (int) $item['time_slot_id'], $slotItems);

            // Remove unselected slots
            $subscription->timeSlots()
                ->whereNotIn('time_slot_id', $incomingTimeSlotIds)
                ->delete();

            foreach ($slotItems as $slotItem) {
                $timeSlotId = (int) $slotItem['time_slot_id'];
                $existing = $subscription->timeSlots()->where('time_slot_id', $timeSlotId)->first();

                if ($existing instanceof SubscriptionTimeSlot) {
                    $existing->update([
                        'portions' => (int) $slotItem['portions'],
                        'total_days' => $totalDays,
                        'start_date' => $startDate->toDateString(),
                        'is_active' => true,
                    ]);
                } else {
                    SubscriptionTimeSlot::query()->create([
                        'kitchen_id' => $kitchenId,
                        'subscription_id' => $subscription->id,
                        'time_slot_id' => $timeSlotId,
                        'portions' => (int) $slotItem['portions'],
                        'total_days' => $totalDays,
                        'start_date' => $startDate->toDateString(),
                        'end_date' => $startDate->toDateString(),
                        'is_active' => true,
                    ]);
                }
            }

            return $this->recalculateEndDates($subscription);
        });
    }

    /**
     * Add a skip for a specific slot or for all active slots (full day skip) and auto-extend end dates.
     *
     * @throws ValidationException
     */
    public function addSkip(
        Subscription $subscription,
        string $skipDate,
        ?int $subscriptionTimeSlotId,
        ?string $reason,
        User $actor,
    ): Subscription {
        $kitchenId = $this->tenantContext->kitchenId();
        $date = Carbon::parse($skipDate)->startOfDay();

        if (! in_array($date->dayOfWeekIso, $subscription->operating_days, true)) {
            throw ValidationException::withMessages([
                'skip_date' => 'Tanggal yang dipilih bukan hari operasional langganan ini.',
            ]);
        }

        if ($date->lt($subscription->start_date)) {
            throw ValidationException::withMessages([
                'skip_date' => 'Tanggal skip tidak boleh sebelum tanggal mulai langganan.',
            ]);
        }

        $targetSlots = $subscriptionTimeSlotId !== null
            ? $subscription->timeSlots()->where('id', $subscriptionTimeSlotId)->where('is_active', true)->get()
            : $subscription->timeSlots()->where('is_active', true)->get();

        if ($targetSlots->isEmpty()) {
            throw ValidationException::withMessages([
                'subscription_time_slot_id' => 'Time slot langganan tidak ditemukan.',
            ]);
        }

        return DB::transaction(function () use ($subscription, $targetSlots, $date, $reason, $actor, $kitchenId): Subscription {
            foreach ($targetSlots as $slot) {
                if ($date->gt($slot->end_date)) {
                    throw ValidationException::withMessages([
                        'skip_date' => 'Tanggal skip melewati masa berakhir slot langganan.',
                    ]);
                }

                SubscriptionSkip::query()->firstOrCreate(
                    [
                        'subscription_time_slot_id' => $slot->id,
                        'skip_date' => $date->toDateString(),
                    ],
                    [
                        'kitchen_id' => $kitchenId,
                        'subscription_id' => $subscription->id,
                        'customer_id' => $subscription->customer_id,
                        'reason' => $reason,
                        'created_by' => $actor->id,
                    ],
                );
            }

            return $this->recalculateEndDates($subscription);
        });
    }

    public function removeSkip(SubscriptionSkip $skip): Subscription
    {
        return DB::transaction(function () use ($skip): Subscription {
            /** @var Subscription $subscription */
            $subscription = $skip->subscription()->firstOrFail();
            $skip->delete();

            return $this->recalculateEndDates($subscription);
        });
    }

    public function recalculateEndDates(Subscription $subscription): Subscription
    {
        $subscription->load(['timeSlots.skips']);
        $maxEndDate = $subscription->start_date->copy();

        foreach ($subscription->timeSlots as $slot) {
            /** @var array<int, string> $skipDates */
            $skipDates = $slot->skips
                ->map(static fn (SubscriptionSkip $skip): string => $skip->skip_date->toDateString())
                ->values()
                ->all();

            $newSlotEnd = $this->calculateEndDate(
                startDate: $slot->start_date,
                totalDays: $slot->total_days,
                operatingDays: $subscription->operating_days,
                skipDates: $skipDates,
            );

            $slot->update(['end_date' => $newSlotEnd->toDateString()]);

            if ($newSlotEnd->gt($maxEndDate)) {
                $maxEndDate = $newSlotEnd->copy();
            }
        }

        $subscription->update(['end_date' => $maxEndDate->toDateString()]);

        return $subscription->refresh()->load(['customer', 'plan', 'timeSlots.timeSlot', 'skips.subscriptionTimeSlot.timeSlot']);
    }

    public function delete(Subscription $subscription): void
    {
        $subscription->delete();
    }
}

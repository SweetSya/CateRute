<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dispatch\AssignCourierRequest;
use App\Http\Requests\Dispatch\GenerateDispatchRequest;
use App\Http\Requests\Dispatch\MoveDeliveryRequest;
use App\Http\Requests\Dispatch\ReorderZoneRequest;
use App\Http\Resources\DispatchBatchResource;
use App\Http\Resources\TimeSlotResource;
use App\Http\Resources\UserResource;
use App\Models\Delivery;
use App\Models\DispatchBatch;
use App\Models\DispatchZone;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Domain\DispatchService;
use App\Services\Reusable\ApiResponseService;
use App\Services\Reusable\TenantContextService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class DispatchController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatchService,
        private readonly TenantContextService $tenantContext,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function show(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', DispatchBatch::class);

        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())
            : now();

        $activeSlots = TimeSlot::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('start_time')
            ->get();

        $selectedSlot = $request->filled('time_slot_id')
            ? $activeSlots->firstWhere('id', $request->integer('time_slot_id'))
                ?? TimeSlot::query()->find($request->integer('time_slot_id'))
            : $activeSlots->first();

        $batch = $selectedSlot instanceof TimeSlot
            ? $this->dispatchService->getBatchWithZones($date, $selectedSlot)
            : null;

        $couriers = User::query()
            ->forKitchen($this->tenantContext->kitchenId())
            ->where('is_active', true)
            ->orderByRaw("CASE role WHEN 'courier' THEN 1 ELSE 2 END")
            ->orderBy('name')
            ->get();

        return $this->apiResponse->success([
            'date' => $date->toDateString(),
            'available_time_slots' => TimeSlotResource::collection($activeSlots),
            'available_couriers' => UserResource::collection($couriers),
            'batch' => $batch !== null ? new DispatchBatchResource($batch) : null,
        ]);
    }

    public function generate(GenerateDispatchRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', DispatchBatch::class);

        /** @var TimeSlot $slot */
        $slot = TimeSlot::query()->findOrFail($request->integer('time_slot_id'));
        $date = Carbon::parse($request->string('date')->toString());

        $batch = $this->dispatchService->generateZonesAndRoutes(
            date: $date,
            timeSlot: $slot,
            overrides: [
                'max_boxes_per_zone' => $request->filled('max_boxes_per_zone') ? $request->integer('max_boxes_per_zone') : null,
                'max_stops_per_zone' => $request->filled('max_stops_per_zone') ? $request->integer('max_stops_per_zone') : null,
                'max_cluster_radius_km' => $request->filled('max_cluster_radius_km') ? (float) $request->input('max_cluster_radius_km') : null,
            ],
        );

        return $this->apiResponse->success(
            data: new DispatchBatchResource($batch),
            message: "Auto-Zoning selesai: terbentuk {$batch->total_zones} zona untuk {$batch->total_stops} titik.",
        );
    }

    public function assignCourier(AssignCourierRequest $request, DispatchZone $dispatchZone): JsonResponse
    {
        /** @var DispatchBatch $batch */
        $batch = $dispatchZone->batch()->firstOrFail();
        Gate::authorize('manage', $batch);

        $updated = $this->dispatchService->assignCourier(
            zone: $dispatchZone,
            courierId: $request->filled('courier_id') ? $request->integer('courier_id') : null,
        );

        return $this->apiResponse->success(
            data: new DispatchBatchResource($updated),
            message: 'Penugasan kurir berhasil diperbarui.',
        );
    }

    public function reorder(ReorderZoneRequest $request, DispatchZone $dispatchZone): JsonResponse
    {
        /** @var DispatchBatch $batch */
        $batch = $dispatchZone->batch()->firstOrFail();
        Gate::authorize('manage', $batch);

        /** @var array<int, int> $deliveryIds */
        $deliveryIds = $request->input('delivery_ids', []);

        $updated = $this->dispatchService->reorderZoneStops($dispatchZone, $deliveryIds);

        return $this->apiResponse->success(
            data: new DispatchBatchResource($updated),
            message: 'Urutan rute zona berhasil diperbarui.',
        );
    }

    public function moveDelivery(MoveDeliveryRequest $request, Delivery $delivery): JsonResponse
    {
        /** @var DispatchBatch $batch */
        $batch = $delivery->batch()->firstOrFail();
        Gate::authorize('manage', $batch);

        /** @var DispatchZone $targetZone */
        $targetZone = DispatchZone::query()->findOrFail($request->integer('target_zone_id'));

        $updated = $this->dispatchService->moveDeliveryToZone($delivery, $targetZone);

        return $this->apiResponse->success(
            data: new DispatchBatchResource($updated),
            message: "Titik berhasil dipindahkan ke {$targetZone->zone_code}.",
        );
    }

    public function lock(Request $request, DispatchBatch $dispatchBatch): JsonResponse
    {
        Gate::authorize('manage', $dispatchBatch);

        /** @var User $actor */
        $actor = $request->user();
        $locked = $this->dispatchService->lockBatch($dispatchBatch, $actor);

        return $this->apiResponse->success(
            data: new DispatchBatchResource($locked),
            message: 'Rute berhasil dikunci. Siap cetak stiker label & tampil di Mode Kurir.',
        );
    }

    public function unlock(DispatchBatch $dispatchBatch): JsonResponse
    {
        Gate::authorize('manage', $dispatchBatch);

        $unlocked = $this->dispatchService->unlockBatch($dispatchBatch);

        return $this->apiResponse->success(
            data: new DispatchBatchResource($unlocked),
            message: 'Kunci rute dibuka kembali.',
        );
    }
}

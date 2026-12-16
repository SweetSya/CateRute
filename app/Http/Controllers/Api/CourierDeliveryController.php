<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\CompleteDeliveryRequest;
use App\Http\Resources\DeliveryResource;
use App\Http\Resources\DispatchZoneResource;
use App\Models\Delivery;
use App\Models\DispatchZone;
use App\Models\User;
use App\Services\Domain\CourierDeliveryService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

class CourierDeliveryController extends Controller
{
    public function __construct(
        private readonly CourierDeliveryService $courierService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function assignments(Request $request): JsonResponse
    {
        /** @var User $courier */
        $courier = $request->user();
        $date = $request->filled('date')
            ? Carbon::parse($request->string('date')->toString())
            : now();

        $zones = $this->courierService->getAssignments($courier, $date);

        $formattedZones = $zones->map(static function (DispatchZone $zone) use ($request): array {
            $resource = (new DispatchZoneResource($zone))->toArray($request);
            $batch = $zone->batch;
            $timeSlot = $batch !== null ? $batch->timeSlot : null;

            return [
                ...$resource,
                'time_slot_code' => $timeSlot !== null ? $timeSlot->code : '-',
                'time_slot_name' => $timeSlot !== null ? $timeSlot->name : '-',
                'time_range' => $timeSlot !== null
                    ? substr($timeSlot->start_time, 0, 5).'–'.substr($timeSlot->end_time, 0, 5)
                    : '-',
            ];
        })->values()->all();

        return $this->apiResponse->success([
            'date' => $date->toDateString(),
            'is_standby' => $zones->isEmpty(),
            'zones' => $formattedZones,
        ]);
    }

    public function deliver(CompleteDeliveryRequest $request, Delivery $delivery): JsonResponse
    {
        Gate::authorize('deliver', $delivery);

        /** @var User $courier */
        $courier = $request->user();

        $updated = $this->courierService->markDelivered(
            delivery: $delivery,
            courier: $courier,
            notes: $request->string('delivery_notes')->toString() ?: null,
        );

        return $this->apiResponse->success(
            data: new DeliveryResource($updated),
            message: "Pesanan #{$updated->sequence_number} ({$updated->customer_name_snapshot}) ditandai terkirim.",
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TimeSlotResource;
use App\Models\TimeSlot;
use App\Services\Domain\LabelPrintService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LabelController extends Controller
{
    public function __construct(
        private readonly LabelPrintService $labelPrintService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function show(Request $request): JsonResponse
    {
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

        $payload = $selectedSlot instanceof TimeSlot
            ? $this->labelPrintService->getPrintableLabels(
                date: $date,
                timeSlot: $selectedSlot,
                zoneId: $request->filled('zone_id') ? $request->integer('zone_id') : null,
                reverseOrder: $request->boolean('reverse_order'),
                expandPerBox: $request->boolean('expand_per_box'),
            )
            : null;

        return $this->apiResponse->success([
            'date' => $date->toDateString(),
            'available_time_slots' => TimeSlotResource::collection($activeSlots),
            'selected_time_slot_id' => $selectedSlot?->id,
            'print_data' => $payload,
        ]);
    }
}

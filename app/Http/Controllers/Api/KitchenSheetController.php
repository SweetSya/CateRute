<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\KitchenSheet\KitchenSheetRequest;
use App\Http\Resources\TimeSlotResource;
use App\Models\TimeSlot;
use App\Services\Domain\KitchenSheetService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class KitchenSheetController extends Controller
{
    public function __construct(
        private readonly KitchenSheetService $kitchenSheetService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function show(KitchenSheetRequest $request): JsonResponse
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

        $sheet = $selectedSlot instanceof TimeSlot
            ? $this->kitchenSheetService->generate($date, $selectedSlot)
            : null;

        return $this->apiResponse->success([
            'date' => $date->toDateString(),
            'available_time_slots' => TimeSlotResource::collection($activeSlots),
            'sheet' => $sheet,
        ]);
    }
}

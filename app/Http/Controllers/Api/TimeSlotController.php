<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpsertTimeSlotRequest;
use App\Http\Resources\TimeSlotResource;
use App\Models\TimeSlot;
use App\Services\Domain\TimeSlotService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;

class TimeSlotController extends Controller
{
    public function __construct(
        private readonly TimeSlotService $timeSlotService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(): JsonResponse
    {
        return $this->apiResponse->success(
            TimeSlotResource::collection($this->timeSlotService->list()),
        );
    }

    public function store(UpsertTimeSlotRequest $request): JsonResponse
    {
        $slot = $this->timeSlotService->create($request->validated());

        return $this->apiResponse->created(
            data: new TimeSlotResource($slot),
            message: 'Time slot berhasil ditambahkan.',
        );
    }

    public function update(UpsertTimeSlotRequest $request, TimeSlot $timeSlot): JsonResponse
    {
        $updated = $this->timeSlotService->update($timeSlot, $request->validated());

        return $this->apiResponse->success(
            data: new TimeSlotResource($updated),
            message: 'Time slot berhasil diperbarui.',
        );
    }

    public function destroy(TimeSlot $timeSlot): JsonResponse
    {
        $this->timeSlotService->delete($timeSlot);

        return $this->apiResponse->success(
            message: 'Time slot berhasil dihapus.',
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpsertSubscriptionPlanRequest;
use App\Http\Resources\SubscriptionPlanResource;
use App\Models\SubscriptionPlan;
use App\Services\Domain\SubscriptionPlanService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;

class SubscriptionPlanController extends Controller
{
    public function __construct(
        private readonly SubscriptionPlanService $planService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(): JsonResponse
    {
        return $this->apiResponse->success(
            SubscriptionPlanResource::collection($this->planService->list()),
        );
    }

    public function store(UpsertSubscriptionPlanRequest $request): JsonResponse
    {
        $plan = $this->planService->create($request->validated());

        return $this->apiResponse->created(
            data: new SubscriptionPlanResource($plan),
            message: 'Paket langganan berhasil ditambahkan.',
        );
    }

    public function update(UpsertSubscriptionPlanRequest $request, SubscriptionPlan $subscriptionPlan): JsonResponse
    {
        $updated = $this->planService->update($subscriptionPlan, $request->validated());

        return $this->apiResponse->success(
            data: new SubscriptionPlanResource($updated),
            message: 'Paket langganan berhasil diperbarui.',
        );
    }

    public function destroy(SubscriptionPlan $subscriptionPlan): JsonResponse
    {
        $this->planService->delete($subscriptionPlan);

        return $this->apiResponse->success(
            message: 'Paket langganan berhasil dihapus.',
        );
    }
}

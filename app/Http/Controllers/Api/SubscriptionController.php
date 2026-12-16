<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\UpsertSubscriptionRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use App\Services\Domain\SubscriptionService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SubscriptionController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Subscription::class);

        $paginator = $this->subscriptionService->paginate(
            filters: [
                'search' => $request->string('search')->toString() ?: null,
                'status' => $request->string('status')->toString() ?: null,
                'customer_id' => $request->filled('customer_id') ? $request->integer('customer_id') : null,
            ],
            perPage: min(100, max(5, $request->integer('per_page', 15))),
        );

        return $this->apiResponse->paginated($paginator, SubscriptionResource::class);
    }

    public function show(Subscription $subscription): JsonResponse
    {
        Gate::authorize('view', $subscription);

        $subscription->load(['customer.dietaryTags', 'plan', 'timeSlots.timeSlot', 'skips.subscriptionTimeSlot.timeSlot']);

        return $this->apiResponse->success(new SubscriptionResource($subscription));
    }

    public function store(UpsertSubscriptionRequest $request): JsonResponse
    {
        Gate::authorize('create', Subscription::class);

        $subscription = $this->subscriptionService->create($request->validated());

        return $this->apiResponse->created(
            data: new SubscriptionResource($subscription),
            message: 'Langganan berhasil dibuat.',
        );
    }

    public function update(UpsertSubscriptionRequest $request, Subscription $subscription): JsonResponse
    {
        Gate::authorize('update', $subscription);

        $updated = $this->subscriptionService->update($subscription, $request->validated());

        return $this->apiResponse->success(
            data: new SubscriptionResource($updated),
            message: 'Langganan berhasil diperbarui.',
        );
    }

    public function destroy(Subscription $subscription): JsonResponse
    {
        Gate::authorize('delete', $subscription);

        $this->subscriptionService->delete($subscription);

        return $this->apiResponse->success(
            message: 'Langganan berhasil dihapus.',
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Subscription\StoreSubscriptionSkipRequest;
use App\Http\Resources\SubscriptionResource;
use App\Models\Subscription;
use App\Models\SubscriptionSkip;
use App\Models\User;
use App\Services\Domain\SubscriptionService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class SubscriptionSkipController extends Controller
{
    public function __construct(
        private readonly SubscriptionService $subscriptionService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function store(StoreSubscriptionSkipRequest $request, Subscription $subscription): JsonResponse
    {
        Gate::authorize('update', $subscription);

        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->subscriptionService->addSkip(
            subscription: $subscription,
            skipDate: $request->string('skip_date')->toString(),
            subscriptionTimeSlotId: $request->filled('subscription_time_slot_id')
                ? $request->integer('subscription_time_slot_id')
                : null,
            reason: $request->string('reason')->toString() ?: null,
            actor: $actor,
        );

        return $this->apiResponse->created(
            data: new SubscriptionResource($updated),
            message: 'Jadwal skip dicatat dan tanggal akhir paket otomatis diperpanjang.',
        );
    }

    public function destroy(SubscriptionSkip $subscriptionSkip): JsonResponse
    {
        /** @var Subscription $subscription */
        $subscription = $subscriptionSkip->subscription()->firstOrFail();
        Gate::authorize('update', $subscription);

        $updated = $this->subscriptionService->removeSkip($subscriptionSkip);

        return $this->apiResponse->success(
            data: new SubscriptionResource($updated),
            message: 'Jadwal skip dibatalkan dan tanggal akhir disesuaikan ulang.',
        );
    }
}

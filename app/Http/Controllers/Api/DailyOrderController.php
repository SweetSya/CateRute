<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DailyOrder\UpsertDailyOrderRequest;
use App\Http\Resources\DailyOrderResource;
use App\Models\DailyOrder;
use App\Models\User;
use App\Services\Domain\DailyOrderService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DailyOrderController extends Controller
{
    public function __construct(
        private readonly DailyOrderService $dailyOrderService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', DailyOrder::class);

        $paginator = $this->dailyOrderService->paginate(
            filters: [
                'order_date' => $request->string('order_date')->toString() ?: null,
                'time_slot_id' => $request->filled('time_slot_id') ? $request->integer('time_slot_id') : null,
                'status' => $request->string('status')->toString() ?: null,
                'search' => $request->string('search')->toString() ?: null,
            ],
            perPage: min(100, max(5, $request->integer('per_page', 20))),
        );

        return $this->apiResponse->paginated($paginator, DailyOrderResource::class);
    }

    public function show(DailyOrder $dailyOrder): JsonResponse
    {
        Gate::authorize('view', $dailyOrder);

        $dailyOrder->load(['customer', 'timeSlot', 'dietaryTags']);

        return $this->apiResponse->success(new DailyOrderResource($dailyOrder));
    }

    public function store(UpsertDailyOrderRequest $request): JsonResponse
    {
        Gate::authorize('create', DailyOrder::class);

        /** @var User $actor */
        $actor = $request->user();
        $order = $this->dailyOrderService->create($request->validated(), $actor);

        return $this->apiResponse->created(
            data: new DailyOrderResource($order),
            message: 'Order harian berhasil ditambahkan.',
        );
    }

    public function update(UpsertDailyOrderRequest $request, DailyOrder $dailyOrder): JsonResponse
    {
        Gate::authorize('update', $dailyOrder);

        $updated = $this->dailyOrderService->update($dailyOrder, $request->validated());

        return $this->apiResponse->success(
            data: new DailyOrderResource($updated),
            message: 'Order harian berhasil diperbarui.',
        );
    }

    public function destroy(DailyOrder $dailyOrder): JsonResponse
    {
        Gate::authorize('delete', $dailyOrder);

        $this->dailyOrderService->delete($dailyOrder);

        return $this->apiResponse->success(
            message: 'Order harian berhasil dihapus.',
        );
    }
}

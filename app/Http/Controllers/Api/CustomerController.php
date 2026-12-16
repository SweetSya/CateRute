<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\UpsertCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Services\Domain\CustomerService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function __construct(
        private readonly CustomerService $customerService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Customer::class);

        $isActive = $request->has('is_active') && $request->input('is_active') !== ''
            ? $request->boolean('is_active')
            : null;
        $isVip = $request->has('is_vip') && $request->input('is_vip') !== ''
            ? $request->boolean('is_vip')
            : null;

        $paginator = $this->customerService->paginate(
            filters: [
                'search' => $request->string('search')->toString() ?: null,
                'is_active' => $isActive,
                'is_vip' => $isVip,
            ],
            perPage: min(100, max(5, $request->integer('per_page', 15))),
        );

        return $this->apiResponse->paginated($paginator, CustomerResource::class);
    }

    public function show(Customer $customer): JsonResponse
    {
        Gate::authorize('view', $customer);

        $customer->load(['dietaryTags'])->loadCount(['subscriptions', 'dailyOrders']);

        return $this->apiResponse->success(new CustomerResource($customer));
    }

    public function store(UpsertCustomerRequest $request): JsonResponse
    {
        Gate::authorize('create', Customer::class);

        $customer = $this->customerService->create($request->validated());

        return $this->apiResponse->created(
            data: new CustomerResource($customer),
            message: 'Pelanggan berhasil ditambahkan.',
        );
    }

    public function update(UpsertCustomerRequest $request, Customer $customer): JsonResponse
    {
        Gate::authorize('update', $customer);

        $updated = $this->customerService->update($customer, $request->validated());

        return $this->apiResponse->success(
            data: new CustomerResource($updated),
            message: 'Data pelanggan berhasil diperbarui.',
        );
    }

    public function destroy(Customer $customer): JsonResponse
    {
        Gate::authorize('delete', $customer);

        $this->customerService->delete($customer);

        return $this->apiResponse->success(
            message: 'Pelanggan berhasil dihapus.',
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpsertDietaryTagRequest;
use App\Http\Resources\DietaryTagResource;
use App\Models\DietaryTag;
use App\Services\Domain\DietaryTagService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;

class DietaryTagController extends Controller
{
    public function __construct(
        private readonly DietaryTagService $dietaryTagService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(): JsonResponse
    {
        return $this->apiResponse->success(
            DietaryTagResource::collection($this->dietaryTagService->list()),
        );
    }

    public function store(UpsertDietaryTagRequest $request): JsonResponse
    {
        $tag = $this->dietaryTagService->create($request->validated());

        return $this->apiResponse->created(
            data: new DietaryTagResource($tag),
            message: 'Tag pantangan berhasil ditambahkan.',
        );
    }

    public function update(UpsertDietaryTagRequest $request, DietaryTag $dietaryTag): JsonResponse
    {
        $updated = $this->dietaryTagService->update($dietaryTag, $request->validated());

        return $this->apiResponse->success(
            data: new DietaryTagResource($updated),
            message: 'Tag pantangan berhasil diperbarui.',
        );
    }

    public function destroy(DietaryTag $dietaryTag): JsonResponse
    {
        $this->dietaryTagService->delete($dietaryTag);

        return $this->apiResponse->success(
            message: 'Tag pantangan berhasil dihapus.',
        );
    }
}

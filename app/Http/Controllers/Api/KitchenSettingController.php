<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateKitchenSettingsRequest;
use App\Http\Resources\KitchenResource;
use App\Services\Domain\KitchenService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

class KitchenSettingController extends Controller
{
    public function __construct(
        private readonly KitchenService $kitchenService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function show(): JsonResponse
    {
        return $this->apiResponse->success(
            new KitchenResource($this->kitchenService->current()),
        );
    }

    public function update(UpdateKitchenSettingsRequest $request): JsonResponse
    {
        $logo = $request->file('logo');

        $kitchen = $this->kitchenService->updateProfile(
            data: $request->validated(),
            logo: $logo instanceof UploadedFile ? $logo : null,
        );

        return $this->apiResponse->success(
            data: new KitchenResource($kitchen),
            message: 'Pengaturan dapur berhasil disimpan.',
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\ParseCoordinateRequest;
use App\Services\Reusable\ApiResponseService;
use App\Services\Reusable\CoordinateParserService;
use Illuminate\Http\JsonResponse;

class CoordinateController extends Controller
{
    public function __construct(
        private readonly CoordinateParserService $coordinateParser,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function parse(ParseCoordinateRequest $request): JsonResponse
    {
        $parsed = $this->coordinateParser->parseOrResolve(
            $request->string('input')->toString(),
        );

        if ($parsed === null) {
            return $this->apiResponse->error(
                message: 'Koordinat tidak dapat diekstrak dari tautan tersebut. Pastikan menyalin link Share Location Google Maps/WA yang valid.',
                errors: ['input' => ['Format koordinat atau tautan tidak dikenali.']],
                status: 422,
            );
        }

        return $this->apiResponse->success(
            data: $parsed,
            message: 'Koordinat berhasil diekstrak.',
        );
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpsertTeamMemberRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\Domain\TeamMemberService;
use App\Services\Reusable\ApiResponseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeamMemberController extends Controller
{
    public function __construct(
        private readonly TeamMemberService $teamMemberService,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function index(): JsonResponse
    {
        return $this->apiResponse->success(
            UserResource::collection($this->teamMemberService->list()),
        );
    }

    public function store(UpsertTeamMemberRequest $request): JsonResponse
    {
        $member = $this->teamMemberService->create($request->validated());

        return $this->apiResponse->created(
            data: new UserResource($member),
            message: 'Anggota tim berhasil ditambahkan.',
        );
    }

    public function update(UpsertTeamMemberRequest $request, User $teamMember): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $updated = $this->teamMemberService->update($teamMember, $request->validated(), $actor);

        return $this->apiResponse->success(
            data: new UserResource($updated),
            message: 'Anggota tim berhasil diperbarui.',
        );
    }

    public function destroy(Request $request, User $teamMember): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $this->teamMemberService->delete($teamMember, $actor);

        return $this->apiResponse->success(
            message: 'Anggota tim berhasil dihapus.',
        );
    }
}

<?php

namespace App\Services\Domain;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Reusable\TenantContextService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TeamMemberService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * @return Collection<int, User>
     */
    public function list(): Collection
    {
        return User::query()
            ->forKitchen($this->tenantContext->kitchenId())
            ->orderByRaw("CASE role WHEN 'owner' THEN 1 WHEN 'admin' THEN 2 WHEN 'kitchen_staff' THEN 3 ELSE 4 END")
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): User
    {
        $data['kitchen_id'] = $this->tenantContext->kitchenId();

        if (($data['role'] ?? null) !== UserRole::Courier->value) {
            $data['courier_code'] = null;
            $data['max_boxes_override'] = null;
            $data['max_stops_override'] = null;
        }

        return User::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException|ValidationException
     */
    public function update(User $member, array $data, User $actor): User
    {
        $this->assertSameKitchen($member);

        $newRole = isset($data['role']) ? UserRole::from((string) $data['role']) : $member->role;
        $newActive = array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $member->is_active;

        if ($member->id === $actor->id && ! $newActive) {
            throw ValidationException::withMessages([
                'is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.',
            ]);
        }

        if ($member->role === UserRole::Owner && ($newRole !== UserRole::Owner || ! $newActive)) {
            $this->ensureAnotherActiveOwnerExists($member);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if ($newRole !== UserRole::Courier) {
            $data['courier_code'] = null;
            $data['max_boxes_override'] = null;
            $data['max_stops_override'] = null;
        }

        unset($data['kitchen_id']);

        $member->update($data);

        return $member->refresh();
    }

    /**
     * @throws AuthorizationException|ValidationException
     */
    public function delete(User $member, User $actor): void
    {
        $this->assertSameKitchen($member);

        if ($member->id === $actor->id) {
            throw ValidationException::withMessages([
                'member' => 'Anda tidak dapat menghapus akun Anda sendiri.',
            ]);
        }

        if ($member->role === UserRole::Owner) {
            $this->ensureAnotherActiveOwnerExists($member);
        }

        $member->delete();
    }

    /**
     * @throws AuthorizationException
     */
    private function assertSameKitchen(User $member): void
    {
        if ($member->kitchen_id !== $this->tenantContext->kitchenId()) {
            throw new AuthorizationException('Anggota tim bukan milik dapur Anda.');
        }
    }

    /**
     * @throws ValidationException
     */
    private function ensureAnotherActiveOwnerExists(User $excludingMember): void
    {
        $otherOwnersCount = User::query()
            ->forKitchen($this->tenantContext->kitchenId())
            ->where('role', UserRole::Owner->value)
            ->where('is_active', true)
            ->where('id', '!=', $excludingMember->id)
            ->count();

        if ($otherOwnersCount === 0) {
            throw ValidationException::withMessages([
                'role' => 'Minimal harus ada 1 akun Pemilik Dapur yang aktif.',
            ]);
        }
    }
}

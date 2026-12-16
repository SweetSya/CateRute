<?php

namespace App\Services\Domain;

use App\Models\DietaryTag;
use Illuminate\Database\Eloquent\Collection;

class DietaryTagService
{
    /**
     * @return Collection<int, DietaryTag>
     */
    public function list(): Collection
    {
        return DietaryTag::query()
            ->orderBy('name')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): DietaryTag
    {
        $data['name'] = trim((string) $data['name']);

        return DietaryTag::query()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(DietaryTag $dietaryTag, array $data): DietaryTag
    {
        if (isset($data['name'])) {
            $data['name'] = trim((string) $data['name']);
        }

        $dietaryTag->update($data);

        return $dietaryTag->refresh();
    }

    public function delete(DietaryTag $dietaryTag): void
    {
        $dietaryTag->delete();
    }
}

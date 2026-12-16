<?php

namespace App\Services\Domain;

use App\Models\Kitchen;
use App\Services\Reusable\CoordinateParserService;
use App\Services\Reusable\FileManagerService;
use App\Services\Reusable\TenantContextService;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class KitchenService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
        private readonly FileManagerService $fileManager,
        private readonly CoordinateParserService $coordinateParser,
    ) {}

    public function current(): Kitchen
    {
        return $this->tenantContext->kitchen();
    }

    /**
     * Update the active kitchen profile, hub coordinates, operational mode, and optional logo.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function updateProfile(array $data, ?UploadedFile $logo = null): Kitchen
    {
        $kitchen = $this->tenantContext->kitchen();

        if (! empty($data['maps_url']) && is_string($data['maps_url'])) {
            $parsed = $this->coordinateParser->parse($data['maps_url']);

            if ($parsed === null) {
                throw ValidationException::withMessages([
                    'maps_url' => 'Koordinat tidak ditemukan pada tautan tersebut. Pastikan berisi koordinat lat,lng.',
                ]);
            }

            $data['latitude'] = $parsed['latitude'];
            $data['longitude'] = $parsed['longitude'];
        }

        unset($data['maps_url'], $data['logo']);

        if ($logo instanceof UploadedFile) {
            $uploaded = $this->fileManager->replace(
                oldPath: $kitchen->logo_path,
                newFile: $logo,
                folder: 'branding',
                disk: 'public',
                kitchenId: $kitchen->id,
            );
            $data['logo_path'] = $uploaded['path'];
        }

        $kitchen->update($data);

        return $kitchen->refresh();
    }
}

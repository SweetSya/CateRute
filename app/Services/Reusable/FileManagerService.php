<?php

namespace App\Services\Reusable;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileManagerService
{
    public function __construct(
        private readonly TenantContextService $tenantContext,
    ) {}

    /**
     * Upload a file into the tenant-isolated local directory: kitchens/{kitchen_id}/{folder}/{uuid}.{ext}.
     *
     * @return array{path: string, disk: string, mime: string, size: int, original_name: string}
     *
     * @throws AuthorizationException
     */
    public function upload(
        UploadedFile $file,
        string $folder,
        string $disk = 'local',
        ?int $kitchenId = null,
    ): array {
        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();
        $cleanFolder = $this->sanitizeFolder($folder);
        $directory = "kitchens/{$resolvedKitchenId}/{$cleanFolder}";

        $extension = $file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'bin';
        $filename = Str::uuid()->toString().'.'.strtolower($extension);

        $storedPath = $file->storeAs($directory, $filename, ['disk' => $disk]);

        if (! is_string($storedPath)) {
            throw new InvalidArgumentException('Failed to store uploaded file.');
        }

        return [
            'path' => $storedPath,
            'disk' => $disk,
            'mime' => $file->getMimeType() ?? 'application/octet-stream',
            'size' => $file->getSize() ?: 0,
            'original_name' => $file->getClientOriginalName(),
        ];
    }

    /**
     * Upload a replacement file first, then remove the old tenant-owned file if present.
     *
     * @return array{path: string, disk: string, mime: string, size: int, original_name: string}
     *
     * @throws AuthorizationException
     */
    public function replace(
        ?string $oldPath,
        UploadedFile $newFile,
        string $folder,
        string $disk = 'local',
        ?int $kitchenId = null,
    ): array {
        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();

        if ($oldPath !== null && $oldPath !== '') {
            $this->assertBelongsToKitchen($oldPath, $resolvedKitchenId);
        }

        $uploaded = $this->upload($newFile, $folder, $disk, $resolvedKitchenId);

        if ($oldPath !== null && $oldPath !== '') {
            $this->delete($oldPath, $disk, $resolvedKitchenId);
        }

        return $uploaded;
    }

    /**
     * Check whether a tenant-owned file exists on the given disk.
     *
     * @throws AuthorizationException
     */
    public function exists(string $path, string $disk = 'local', ?int $kitchenId = null): bool
    {
        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();
        $normalized = $this->assertBelongsToKitchen($path, $resolvedKitchenId);

        return Storage::disk($disk)->exists($normalized);
    }

    /**
     * Delete a tenant-owned file safely.
     *
     * @throws AuthorizationException
     */
    public function delete(?string $path, string $disk = 'local', ?int $kitchenId = null): bool
    {
        if ($path === null || $path === '') {
            return false;
        }

        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();
        $normalized = $this->assertBelongsToKitchen($path, $resolvedKitchenId);

        if (! Storage::disk($disk)->exists($normalized)) {
            return false;
        }

        return Storage::disk($disk)->delete($normalized);
    }

    /**
     * Return a public URL for a file stored on the public disk after verifying tenant ownership.
     *
     * @throws AuthorizationException
     */
    public function getPublicUrl(?string $path, ?int $kitchenId = null): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();
        $normalized = $this->assertBelongsToKitchen($path, $resolvedKitchenId);

        return Storage::disk('public')->url($normalized);
    }

    /**
     * Stream a private tenant file from local storage after enforcing tenant isolation.
     *
     * @throws AuthorizationException
     */
    public function servePrivate(string $path, ?int $kitchenId = null): StreamedResponse
    {
        $resolvedKitchenId = $kitchenId ?? $this->tenantContext->kitchenId();
        $normalized = $this->assertBelongsToKitchen($path, $resolvedKitchenId);

        if (! Storage::disk('local')->exists($normalized)) {
            abort(404, 'File tidak ditemukan.');
        }

        return Storage::disk('local')->response($normalized);
    }

    /**
     * Normalize a relative storage path and ensure it strictly belongs to kitchens/{kitchenId}/.
     *
     * @throws AuthorizationException
     */
    public function assertBelongsToKitchen(string $path, int $kitchenId): string
    {
        if (str_contains($path, "\0") || str_contains($path, '\\')) {
            throw new AuthorizationException('Invalid storage file path.');
        }

        $normalized = ltrim($path, '/');
        $segments = explode('/', $normalized);

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                throw new AuthorizationException('Path traversal is not permitted.');
            }
        }

        $expectedPrefix = "kitchens/{$kitchenId}/";

        if (! str_starts_with($normalized, $expectedPrefix)) {
            throw new AuthorizationException('Access to files outside your kitchen tenant is forbidden.');
        }

        return $normalized;
    }

    private function sanitizeFolder(string $folder): string
    {
        $trimmed = trim($folder, "/ \t\n\r\0\x0B");

        if ($trimmed === '') {
            throw new InvalidArgumentException('Storage folder cannot be empty.');
        }

        $segments = explode('/', $trimmed);
        $cleanSegments = [];

        foreach ($segments as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..' || ! preg_match('/^[a-zA-Z0-9_-]+$/', $segment)) {
                throw new InvalidArgumentException("Invalid storage folder segment: {$segment}");
            }

            $cleanSegments[] = $segment;
        }

        return implode('/', $cleanSegments);
    }
}

<?php

use App\Models\Kitchen;
use App\Models\User;
use App\Services\Reusable\FileManagerService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('file manager uploads, replaces, checks, and deletes files strictly within tenant namespace', function (): void {
    Storage::fake('local');

    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();
    $userA = User::factory()->create(['kitchen_id' => $kitchenA->id]);

    $this->actingAs($userA);

    /** @var FileManagerService $fileManager */
    $fileManager = app(FileManagerService::class);

    $uploaded = $fileManager->upload(
        UploadedFile::fake()->image('logo.png'),
        'branding',
        'local',
    );

    expect($uploaded['path'])->toStartWith("kitchens/{$kitchenA->id}/branding/")
        ->and($fileManager->exists($uploaded['path'], 'local'))->toBeTrue();

    $replaced = $fileManager->replace(
        $uploaded['path'],
        UploadedFile::fake()->image('logo-v2.png'),
        'branding',
        'local',
    );

    expect($fileManager->exists($uploaded['path'], 'local'))->toBeFalse()
        ->and($fileManager->exists($replaced['path'], 'local'))->toBeTrue();

    expect(fn () => $fileManager->exists("kitchens/{$kitchenB->id}/branding/secret.png", 'local'))
        ->toThrow(AuthorizationException::class);

    expect(fn () => $fileManager->delete("kitchens/{$kitchenA->id}/../{$kitchenB->id}/branding/secret.png", 'local'))
        ->toThrow(AuthorizationException::class);

    expect($fileManager->delete($replaced['path'], 'local'))->toBeTrue()
        ->and($fileManager->exists($replaced['path'], 'local'))->toBeFalse();
});

test('file api endpoint isolates private file downloads per kitchen tenant', function (): void {
    Storage::fake('local');

    $kitchenA = Kitchen::factory()->create();
    $kitchenB = Kitchen::factory()->create();

    $userA = User::factory()->create(['kitchen_id' => $kitchenA->id]);
    $userB = User::factory()->create(['kitchen_id' => $kitchenB->id]);

    $uploadResponse = $this->actingAs($userA)->postJson('/api/v1/files', [
        'file' => UploadedFile::fake()->image('pod.jpg'),
        'folder' => 'deliveries',
        'disk' => 'local',
    ]);

    $uploadResponse->assertCreated();

    /** @var string $storedPath */
    $storedPath = $uploadResponse->json('data.path');

    expect($storedPath)->toStartWith("kitchens/{$kitchenA->id}/deliveries/");

    $this->actingAs($userA)
        ->get("/api/v1/files/private/{$storedPath}")
        ->assertOk();

    $this->actingAs($userB)
        ->getJson("/api/v1/files/private/{$storedPath}")
        ->assertForbidden();
});

test('file api rejects disallowed folders and executable file types', function (): void {
    Storage::fake('local');

    $kitchen = Kitchen::factory()->create();
    $user = User::factory()->create(['kitchen_id' => $kitchen->id]);

    $this->actingAs($user)
        ->postJson('/api/v1/files', [
            'file' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
            'folder' => 'unknown',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['file', 'folder']);
});

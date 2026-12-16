<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\File\UploadFileRequest;
use App\Services\Reusable\ApiResponseService;
use App\Services\Reusable\FileManagerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FileController extends Controller
{
    public function __construct(
        private readonly FileManagerService $fileManager,
        private readonly ApiResponseService $apiResponse,
    ) {}

    public function store(UploadFileRequest $request): JsonResponse
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $folder = $request->string('folder')->toString();
        $disk = $request->string('disk', 'local')->toString();

        $stored = $this->fileManager->upload($file, $folder, $disk);

        return $this->apiResponse->created($stored, 'File berhasil diunggah.');
    }

    public function showPrivate(string $path): StreamedResponse
    {
        return $this->fileManager->servePrivate($path);
    }
}

<?php

use App\Http\Controllers\Api\FileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'kitchen.active'])->group(function (): void {
    Route::post('/files', [FileController::class, 'store'])->name('api.files.store');
    Route::get('/files/private/{path}', [FileController::class, 'showPrivate'])
        ->where('path', '.*')
        ->name('api.files.private.show');
});

<?php

use App\Http\Controllers\Api\CoordinateController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DietaryTagController;
use App\Http\Controllers\Api\FileController;
use App\Http\Controllers\Api\KitchenSettingController;
use App\Http\Controllers\Api\SubscriptionPlanController;
use App\Http\Controllers\Api\TeamMemberController;
use App\Http\Controllers\Api\TimeSlotController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'kitchen.active'])->group(function (): void {
    Route::post('/files', [FileController::class, 'store'])->name('api.files.store');
    Route::get('/files/private/{path}', [FileController::class, 'showPrivate'])
        ->where('path', '.*')
        ->name('api.files.private.show');

    Route::post('/coordinates/parse', [CoordinateController::class, 'parse'])->name('api.coordinates.parse');

    Route::middleware('role:owner,admin')->group(function (): void {
        Route::apiResource('customers', CustomerController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy'])
            ->names('api.customers');
    });

    Route::middleware('role:owner,admin')->prefix('settings')->name('api.settings.')->group(function (): void {
        Route::get('/kitchen', [KitchenSettingController::class, 'show'])->name('kitchen.show');
        Route::post('/kitchen', [KitchenSettingController::class, 'update'])->name('kitchen.update');

        Route::apiResource('time-slots', TimeSlotController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['time-slots' => 'timeSlot']);

        Route::apiResource('dietary-tags', DietaryTagController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['dietary-tags' => 'dietaryTag']);

        Route::apiResource('subscription-plans', SubscriptionPlanController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['subscription-plans' => 'subscriptionPlan']);

        Route::apiResource('team-members', TeamMemberController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->parameters(['team-members' => 'teamMember']);
    });
});

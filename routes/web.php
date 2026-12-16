<?php

use App\Http\Controllers\Web\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Web\CourierController;
use App\Http\Controllers\Web\CustomerController;
use App\Http\Controllers\Web\DailyOrderController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\DispatchController;
use App\Http\Controllers\Web\KitchenSheetController;
use App\Http\Controllers\Web\LabelController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\SubscriptionController;
use App\Models\User;
use App\Services\Domain\AuthService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request, AuthService $authService): RedirectResponse {
    $user = $request->user();

    if ($user instanceof User) {
        return redirect()->route($authService->landingRouteFor($user));
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'kitchen.active'])->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('dashboard');

    Route::get('/settings', [SettingsController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('settings.index');

    Route::middleware('role:owner,admin')->prefix('customers')->name('customers.')->group(function (): void {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::get('/{customer}', [CustomerController::class, 'show'])->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
    });

    Route::middleware('role:owner,admin')->prefix('subscriptions')->name('subscriptions.')->group(function (): void {
        Route::get('/', [SubscriptionController::class, 'index'])->name('index');
        Route::get('/create', [SubscriptionController::class, 'create'])->name('create');
        Route::get('/{subscription}', [SubscriptionController::class, 'show'])->name('show');
        Route::get('/{subscription}/edit', [SubscriptionController::class, 'edit'])->name('edit');
    });

    Route::middleware('role:owner,admin')->prefix('daily-orders')->name('daily-orders.')->group(function (): void {
        Route::get('/', [DailyOrderController::class, 'index'])->name('index');
        Route::get('/create', [DailyOrderController::class, 'create'])->name('create');
        Route::get('/{dailyOrder}/edit', [DailyOrderController::class, 'edit'])->name('edit');
    });

    Route::get('/kitchen-sheet', [KitchenSheetController::class, 'index'])
        ->middleware('role:owner,admin,kitchen_staff')
        ->name('kitchen-sheet.index');

    Route::get('/dispatch', [DispatchController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('dispatch.index');

    Route::get('/labels', [LabelController::class, 'index'])
        ->middleware('role:owner,admin,kitchen_staff')
        ->name('labels.index');

    Route::get('/courier', [CourierController::class, 'index'])
        ->middleware('role:courier')
        ->name('courier.index');
});

<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DailyOrder;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DailyOrderController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', DailyOrder::class);

        return Inertia::render('DailyOrders/index');
    }

    public function create(): Response
    {
        Gate::authorize('create', DailyOrder::class);

        return Inertia::render('DailyOrders/create');
    }

    public function edit(DailyOrder $dailyOrder): Response
    {
        Gate::authorize('update', $dailyOrder);

        return Inertia::render('DailyOrders/edit', [
            'dailyOrderId' => $dailyOrder->id,
        ]);
    }
}

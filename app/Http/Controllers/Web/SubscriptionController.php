<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Subscription::class);

        return Inertia::render('Subscriptions/index');
    }

    public function create(): Response
    {
        Gate::authorize('create', Subscription::class);

        return Inertia::render('Subscriptions/create');
    }

    public function show(Subscription $subscription): Response
    {
        Gate::authorize('view', $subscription);

        return Inertia::render('Subscriptions/show', [
            'subscriptionId' => $subscription->id,
        ]);
    }

    public function edit(Subscription $subscription): Response
    {
        Gate::authorize('update', $subscription);

        return Inertia::render('Subscriptions/edit', [
            'subscriptionId' => $subscription->id,
        ]);
    }
}

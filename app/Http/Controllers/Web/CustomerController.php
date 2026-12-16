<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Customer::class);

        return Inertia::render('Customers/index');
    }

    public function create(): Response
    {
        Gate::authorize('create', Customer::class);

        return Inertia::render('Customers/create');
    }

    public function show(Customer $customer): Response
    {
        Gate::authorize('view', $customer);

        return Inertia::render('Customers/show', [
            'customerId' => $customer->id,
        ]);
    }

    public function edit(Customer $customer): Response
    {
        Gate::authorize('update', $customer);

        return Inertia::render('Customers/edit', [
            'customerId' => $customer->id,
        ]);
    }
}

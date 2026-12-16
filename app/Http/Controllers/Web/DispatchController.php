<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\DispatchBatch;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class DispatchController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', DispatchBatch::class);

        return Inertia::render('Dispatch/index');
    }
}

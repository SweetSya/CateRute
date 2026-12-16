<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureKitchenActive
{
    /**
     * Ensure the authenticated user is active and belongs to an active kitchen tenant.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $this->unauthorizedResponse($request, 'Silakan login terlebih dahulu.');
        }

        $user->loadMissing('kitchen');

        if (! $user->is_active || $user->kitchen === null || ! $user->kitchen->is_active) {
            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Akun atau dapur Anda sedang tidak aktif.',
                ], 403);
            }

            return redirect('/')->withErrors([
                'email' => 'Akun atau dapur Anda sedang tidak aktif.',
            ]);
        }

        return $next($request);
    }

    private function unauthorizedResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $message], 401);
        }

        return redirect('/');
    }
}

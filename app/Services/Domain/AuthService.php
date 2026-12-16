<?php

namespace App\Services\Domain;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    /**
     * Authenticate a user, verify their kitchen tenant is active, and return the target landing route name.
     *
     * @throws ValidationException
     */
    public function login(Request $request, string $email, string $password, bool $remember = false): string
    {
        $throttleKey = $this->throttleKey($email, (string) $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => "Terlalu banyak percobaan login. Coba lagi dalam {$seconds} detik.",
            ]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], $remember)) {
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak sesuai.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();
        $user->loadMissing('kitchen');

        if (! $user->is_active || $user->kitchen === null || ! $user->kitchen->is_active) {
            Auth::logout();
            RateLimiter::hit($throttleKey);

            throw ValidationException::withMessages([
                'email' => 'Akun atau dapur Anda sedang tidak aktif. Hubungi pemilik dapur.',
            ]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        return $this->landingRouteFor($user);
    }

    public function logout(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    public function landingRouteFor(User $user): string
    {
        return match ($user->role) {
            UserRole::Courier => 'courier.index',
            UserRole::KitchenStaff => 'kitchen-sheet.index',
            UserRole::Owner, UserRole::Admin => 'dashboard',
        };
    }

    private function throttleKey(string $email, string $ip): string
    {
        return Str::transliterate(Str::lower($email).'|'.$ip);
    }
}

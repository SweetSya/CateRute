<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Reusable\FileManagerService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    public function __construct(
        private readonly FileManagerService $fileManager,
    ) {}

    /**
     * The root template that's loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $kitchenPayload = null;
        $userPayload = null;

        if ($user instanceof User) {
            $user->loadMissing('kitchen');

            $userPayload = [
                'id' => $user->id,
                'kitchen_id' => $user->kitchen_id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role->value,
                'role_label' => $user->role->label(),
                'courier_code' => $user->courier_code,
                'is_active' => $user->is_active,
            ];

            if ($user->kitchen !== null) {
                $kitchenPayload = [
                    'id' => $user->kitchen->id,
                    'name' => $user->kitchen->name,
                    'slug' => $user->kitchen->slug,
                    'order_mode' => $user->kitchen->order_mode->value,
                    'order_mode_label' => $user->kitchen->order_mode->label(),
                    'supports_subscriptions' => $user->kitchen->order_mode->supportsSubscriptions(),
                    'supports_daily_orders' => $user->kitchen->order_mode->supportsDailyOrders(),
                    'timezone' => $user->kitchen->timezone,
                    'default_label_format' => $user->kitchen->default_label_format->value,
                    'logo_url' => $this->fileManager->getPublicUrl(
                        $user->kitchen->logo_path,
                        $user->kitchen->id,
                    ),
                    'latitude' => $user->kitchen->latitude,
                    'longitude' => $user->kitchen->longitude,
                ];
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $userPayload,
                'kitchen' => $kitchenPayload,
            ],
        ];
    }
}

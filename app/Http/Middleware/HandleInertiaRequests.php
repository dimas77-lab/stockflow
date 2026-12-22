<?php

namespace App\Http\Middleware;

use App\Services\PermissionUserService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Laravel\Fortify\Features;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    public function __construct(
        private readonly PermissionUserService $permissionUserService,
    ) {}

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user()?->loadMissing('role');
        $isSuperAdmin = (bool) ($user?->role?->is_super_admin ?? false);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user ? [
                    'id' => (string) $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role ? [
                        'id' => (string) $user->role->id,
                        'name' => $user->role->name,
                        'slug' => $user->role->slug,
                        'is_super_admin' => $isSuperAdmin,
                    ] : null,
                    'is_super_admin' => $isSuperAdmin,
                ] : null,
                'permissions' => $user
                    ? ($isSuperAdmin ? ['*'] : $this->permissionUserService->getUserRouteNames((string) $user->id))
                    : [],
                'unreadNotificationsCount' => $user ? $user->unreadNotifications()->count() : 0,
                'notifications' => $user
                    ? $user->notifications()->latest()->limit(8)->get()->map(fn ($n) => [
                        'id' => (string) $n->id,
                        'type' => class_basename((string) $n->type),
                        'data' => $n->data,
                        'read_at' => $n->read_at?->toISOString(),
                        'created_at' => $n->created_at?->toISOString(),
                    ])->values()
                    : [],
            ],
            'features' => [
                'registrationEnabled' => Features::enabled(Features::registration()),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'warning' => $request->session()->get('warning'),
                'info' => $request->session()->get('info'),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}

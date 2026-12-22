<?php

namespace App\Http\Middleware;

use App\Models\PermissionAccess;
use App\Models\PermissionUser;
use App\Services\PermissionFailService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PermissionCheck
{
    /**
     * @var list<string>
     */
    private const ALLOWLIST = [
        'login',
        'logout',
        'register',
        'password.request',
        'password.email',
        'password.reset',
        'password.update',
        'password.confirm',
        'password.confirmation',
        'verification.notice',
        'verification.verify',
        'verification.send',
        'two-factor.login',
        'two-factor.challenge',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.disable',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
        'two-factor.regenerate-recovery-codes',
        'passkeys.index',
        'passkeys.store',
        'passkeys.update',
        'passkeys.destroy',
        'sanctum.csrf-cookie',
        'storage.local',
        'up',
        'error-403',
        'home',
    ];

    public function __construct(
        private readonly PermissionFailService $permissionFailService,
    ) {}

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawRoute = $request->route()?->getName();

        if (! $rawRoute) {
            return $next($request);
        }

        $currentRoute = Str::after($rawRoute, 'api.');

        if ($this->isAllowlisted($rawRoute, $currentRoute)) {
            return $next($request);
        }

        $permissionAccess = PermissionAccess::query()
            ->where('permission_access_full_route_name', $currentRoute)
            ->first();

        $user = $request->user();

        if ($permissionAccess) {
            if (! $user) {
                $fail = $this->permissionFailService->record(
                    null,
                    (string) $permissionAccess->id,
                    '403',
                    $currentRoute,
                    $request->fullUrl(),
                );

                return $this->deny($request, $fail->id);
            }

            if ((bool) ($user->role?->is_super_admin ?? false)) {
                return $next($request);
            }

            $hasPermission = PermissionUser::query()
                ->where('users_id', $user->id)
                ->where('permission_accesses_id', $permissionAccess->id)
                ->exists();

            if (! $hasPermission) {
                $fail = $this->permissionFailService->record(
                    (string) $user->id,
                    (string) $permissionAccess->id,
                    '403',
                    $currentRoute,
                    $request->fullUrl(),
                );

                return $this->deny($request, $fail->id);
            }

            return $next($request);
        }

        $fail = $this->permissionFailService->record(
            $user?->id ? (string) $user->id : null,
            null,
            '404',
            $currentRoute,
            $request->fullUrl(),
        );

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Not Found',
                'id' => $fail->id,
            ], 404);
        }

        abort(404);
    }

    private function isAllowlisted(string $rawRoute, string $currentRoute): bool
    {
        if (in_array($rawRoute, self::ALLOWLIST, true) || in_array($currentRoute, self::ALLOWLIST, true)) {
            return true;
        }

        foreach (['sanctum.', 'storage.', 'password.', 'verification.', 'two-factor.', 'passkeys.', 'fortify.'] as $prefix) {
            if (str_starts_with($rawRoute, $prefix) || str_starts_with($currentRoute, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function deny(Request $request, string $failId): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Forbidden',
                'id' => $failId,
            ], 403);
        }

        abort(403, 'ID:'.$failId);
    }
}

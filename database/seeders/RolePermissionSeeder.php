<?php

namespace Database\Seeders;

use App\Models\PermissionAccess;
use App\Models\PermissionRole;
use App\Models\Role;
use App\Services\PermissionUserService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $roles = collect([
            ['name' => 'Administrator', 'slug' => 'admin', 'is_super_admin' => true],
            ['name' => 'Sales', 'slug' => 'sales', 'is_super_admin' => false],
            ['name' => 'Warehouse', 'slug' => 'warehouse', 'is_super_admin' => false],
        ])->mapWithKeys(fn (array $attributes): array => [
            $attributes['slug'] => Role::query()->updateOrCreate(
                ['slug' => $attributes['slug']],
                [...$attributes, 'description' => $attributes['name'].' role'],
            ),
        ]);

        $routeNames = collect(Route::getRoutes())
            ->map(static fn ($route): ?string => $route->getName())
            ->filter()
            ->map(static fn (string $name): string => Str::after($name, 'api.'))
            ->unique()
            ->filter(static fn (string $name): bool => $name === 'dashboard'
                || Str::startsWith($name, [
                    'products.',
                    'stock-movements.',
                    'orders.',
                    'reports.orders.',
                    'notifications.',
                    'admin.',
                ]))
            ->values();

        $accessByRoute = [];
        foreach ($routeNames as $routeName) {
            $segments = explode('.', $routeName);
            $parentId = null;
            $path = [];

            foreach ($segments as $index => $segment) {
                $path[] = $segment;
                $fullRouteName = implode('.', $path);
                $parentId = PermissionAccess::query()->updateOrCreate(
                    ['permission_access_full_route_name' => $fullRouteName],
                    [
                        'parent_permission_accesses_id' => $parentId,
                        'permission_access_route_name' => $segment,
                        'permission_access_name' => Str::headline($segment),
                        'permission_access_child_number' => $index,
                        'permission_access_full_name' => collect($path)->map(Str::headline(...))->implode(' > '),
                    ],
                )->id;
            }

            $accessByRoute[$routeName] = (string) $parentId;
        }

        foreach ($roles as $slug => $role) {
            PermissionRole::query()->where('roles_id', $role->id)->delete();

            $assignedRoutes = match ($slug) {
                'admin' => $routeNames->all(),
                'sales' => $routeNames->filter(static fn (string $name): bool => $name === 'dashboard'
                    || Str::startsWith($name, ['products.index', 'products.show', 'orders.', 'reports.orders.export']))
                    ->reject(static fn (string $name): bool => Str::endsWith($name, '.fulfil'))
                    ->all(),
                'warehouse' => $routeNames->filter(static fn (string $name): bool => $name === 'dashboard'
                    || Str::startsWith($name, [
                        'products.index',
                        'products.show',
                        'products.stock-in',
                        'stock-movements.',
                        'orders.index',
                        'orders.show',
                        'orders.fulfil',
                        'orders.cancel',
                        'notifications.index',
                        'notifications.mark-all-read',
                        'notifications.read',
                    ]))
                    ->all(),
                default => [],
            };

            $permissionIds = [];
            foreach ($assignedRoutes as $routeName) {
                $segments = explode('.', $routeName);
                for ($length = 1; $length <= count($segments); $length++) {
                    $ancestorRouteName = implode('.', array_slice($segments, 0, $length));
                    if (isset($accessByRoute[$ancestorRouteName])) {
                        $permissionIds[] = $accessByRoute[$ancestorRouteName];
                    }
                }
            }

            foreach (array_unique($permissionIds) as $permissionId) {
                PermissionRole::query()->firstOrCreate([
                    'roles_id' => $role->id,
                    'permission_accesses_id' => $permissionId,
                ]);
            }
        }

        $permissionUserService = app(PermissionUserService::class);
        foreach ($roles as $role) {
            $permissionUserService->syncByRole((string) $role->id);
        }
    }
}

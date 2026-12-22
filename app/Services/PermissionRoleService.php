<?php

namespace App\Services;

use App\Models\PermissionAccess;
use App\Models\PermissionRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PermissionRoleService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['roles_id', 'permission_accesses_id'];

    public function baseQuery(): Builder
    {
        return PermissionRole::query()->orderBy('id');
    }

    public function all(): Collection
    {
        return $this->baseQuery()->get();
    }

    public function paginate(?string $search = null, int $perPage = 10): LengthAwarePaginator
    {
        $query = $this->baseQuery();

        if ($search !== null && trim($search) !== '') {
            $isExact = str_starts_with($search, '===');
            $keyword = trim($isExact ? substr($search, 3) : $search);

            $query->where(function (Builder $q) use ($keyword, $isExact): void {
                foreach (self::SEARCHABLE as $column) {
                    if ($isExact) {
                        $q->orWhere($column, '=', $keyword);
                    } else {
                        $q->orWhere($column, 'like', "%{$keyword}%");
                    }
                }
            });
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): PermissionRole
    {
        return PermissionRole::query()->create([
            'roles_id' => $data['roles_id'],
            'permission_accesses_id' => $data['permission_accesses_id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PermissionRole $permissionRole, array $data): PermissionRole
    {
        $permissionRole->fill([
            'roles_id' => $data['roles_id'] ?? $permissionRole->roles_id,
            'permission_accesses_id' => $data['permission_accesses_id'] ?? $permissionRole->permission_accesses_id,
        ]);
        $permissionRole->save();

        return $permissionRole;
    }

    public function destroy(PermissionRole $permissionRole): void
    {
        $permissionRole->delete();
    }

    /**
     * Toggle a permission for a role. Parents/children are synced automatically.
     */
    public function toggleWithTree(string $roleId, string $permissionAccessId): void
    {
        DB::transaction(function () use ($roleId, $permissionAccessId): void {
            $access = PermissionAccess::query()->findOrFail($permissionAccessId);
            $descendantIds = $access->getAllIdArrayDescendants();

            $exists = PermissionRole::query()
                ->where('roles_id', $roleId)
                ->where('permission_accesses_id', $access->id)
                ->exists();

            $assignedDescendantCount = empty($descendantIds)
                ? 0
                : PermissionRole::query()
                    ->where('roles_id', $roleId)
                    ->whereIn('permission_accesses_id', $descendantIds)
                    ->count();

            $shouldDelete = $exists && $assignedDescendantCount === count($descendantIds);

            if ($shouldDelete) {
                PermissionRole::query()
                    ->where('roles_id', $roleId)
                    ->where('permission_accesses_id', $access->id)
                    ->delete();

                if (! empty($descendantIds)) {
                    PermissionRole::query()
                        ->where('roles_id', $roleId)
                        ->whereIn('permission_accesses_id', $descendantIds)
                        ->delete();
                }

                $this->deleteParentsWhenNoAssignedDescendants($roleId, $access);

                return;
            }

            PermissionRole::query()->firstOrCreate([
                'roles_id' => $roleId,
                'permission_accesses_id' => $access->id,
            ]);

            foreach ($descendantIds as $descendantId) {
                PermissionRole::query()->firstOrCreate([
                    'roles_id' => $roleId,
                    'permission_accesses_id' => $descendantId,
                ]);
            }

            $this->assignAncestors($roleId, $access);
        });
    }

    /**
     * @param  list<string>  $routeNames
     */
    public function assignByRouteNames(string $roleId, array $routeNames): void
    {
        DB::transaction(function () use ($roleId, $routeNames): void {
            $ids = PermissionAccess::query()
                ->whereIn('permission_access_full_route_name', $routeNames)
                ->pluck('id')
                ->all();

            foreach ($ids as $id) {
                $this->toggleWithTree($roleId, (string) $id);
            }
        });
    }

    private function assignAncestors(string $roleId, PermissionAccess $access): void
    {
        foreach ($access->getAllAncestors() as $ancestor) {
            PermissionRole::query()->firstOrCreate([
                'roles_id' => $roleId,
                'permission_accesses_id' => $ancestor->id,
            ]);
        }
    }

    private function deleteParentsWhenNoAssignedDescendants(string $roleId, PermissionAccess $access): void
    {
        $parent = $access->parent()->first();

        if (! $parent) {
            return;
        }

        $descendantIds = $parent->getAllIdArrayDescendants();
        $assignedCount = empty($descendantIds)
            ? 0
            : PermissionRole::query()
                ->where('roles_id', $roleId)
                ->whereIn('permission_accesses_id', $descendantIds)
                ->count();

        if ($assignedCount === 0) {
            PermissionRole::query()
                ->where('roles_id', $roleId)
                ->where('permission_accesses_id', $parent->id)
                ->delete();

            $this->deleteParentsWhenNoAssignedDescendants($roleId, $parent);
        }
    }
}
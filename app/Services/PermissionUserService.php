<?php

namespace App\Services;

use App\Models\PermissionAccess;
use App\Models\PermissionRole;
use App\Models\PermissionUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PermissionUserService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['users_id', 'permission_accesses_id'];

    public function baseQuery(): Builder
    {
        return PermissionUser::query()->orderBy('id');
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
    public function store(array $data): PermissionUser
    {
        return PermissionUser::query()->create([
            'users_id' => $data['users_id'],
            'permission_accesses_id' => $data['permission_accesses_id'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PermissionUser $permissionUser, array $data): PermissionUser
    {
        $permissionUser->fill([
            'users_id' => $data['users_id'] ?? $permissionUser->users_id,
            'permission_accesses_id' => $data['permission_accesses_id'] ?? $permissionUser->permission_accesses_id,
        ]);
        $permissionUser->save();

        return $permissionUser;
    }

    public function destroyByUser(string $userId): void
    {
        PermissionUser::query()->where('users_id', $userId)->delete();
    }

    /**
     * Sync a user's permissions from their role's permissions.
     */
    public function sync(string $userId): void
    {
        DB::transaction(function () use ($userId): void {
            $user = User::query()->findOrFail($userId);

            PermissionUser::query()->where('users_id', $user->id)->delete();

            if (! $user->roles_id) {
                return;
            }

            $rolePermissionIds = PermissionRole::query()
                ->where('roles_id', $user->roles_id)
                ->pluck('permission_accesses_id')
                ->all();

            $rows = array_map(static fn (string $permissionAccessId): array => [
                'id' => (string) Str::ulid(),
                'users_id' => (string) $user->id,
                'permission_accesses_id' => $permissionAccessId,
                'created_at' => now(),
                'updated_at' => now(),
            ], $rolePermissionIds);

            foreach (array_chunk($rows, 500) as $chunk) {
                if (! empty($chunk)) {
                    PermissionUser::query()->insert($chunk);
                }
            }
        });
    }

    public function syncByRole(string $roleId): void
    {
        $userIds = User::query()->where('roles_id', $roleId)->pluck('id')->all();

        foreach ($userIds as $userId) {
            $this->sync((string) $userId);
        }
    }

    /**
     * Toggle a permission for a user. Parents/children are synced automatically.
     */
    public function toggleWithTree(string $userId, string $permissionAccessId): void
    {
        DB::transaction(function () use ($userId, $permissionAccessId): void {
            $access = PermissionAccess::query()->findOrFail($permissionAccessId);
            $descendantIds = $access->getAllIdArrayDescendants();

            $exists = PermissionUser::query()
                ->where('users_id', $userId)
                ->where('permission_accesses_id', $access->id)
                ->exists();

            $assignedDescendantCount = empty($descendantIds)
                ? 0
                : PermissionUser::query()
                    ->where('users_id', $userId)
                    ->whereIn('permission_accesses_id', $descendantIds)
                    ->count();

            $shouldDelete = $exists && $assignedDescendantCount === count($descendantIds);

            if ($shouldDelete) {
                PermissionUser::query()
                    ->where('users_id', $userId)
                    ->where('permission_accesses_id', $access->id)
                    ->delete();

                if (! empty($descendantIds)) {
                    PermissionUser::query()
                        ->where('users_id', $userId)
                        ->whereIn('permission_accesses_id', $descendantIds)
                        ->delete();
                }

                $this->deleteParentsWhenNoAssignedDescendants($userId, $access);

                return;
            }

            PermissionUser::query()->firstOrCreate([
                'users_id' => $userId,
                'permission_accesses_id' => $access->id,
            ]);

            foreach ($descendantIds as $descendantId) {
                PermissionUser::query()->firstOrCreate([
                    'users_id' => $userId,
                    'permission_accesses_id' => $descendantId,
                ]);
            }

            $this->assignAncestors($userId, $access);
        });
    }

    /**
     * @return list<string>
     */
    public function getUserRouteNames(string $userId): array
    {
        return PermissionUser::query()
            ->where('users_id', $userId)
            ->join('permission_accesses', 'permission_accesses.id', '=', 'permission_users.permission_accesses_id')
            ->whereNotNull('permission_accesses.permission_access_full_route_name')
            ->pluck('permission_accesses.permission_access_full_route_name')
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function assignAncestors(string $userId, PermissionAccess $access): void
    {
        foreach ($access->getAllAncestors() as $ancestor) {
            PermissionUser::query()->firstOrCreate([
                'users_id' => $userId,
                'permission_accesses_id' => $ancestor->id,
            ]);
        }
    }

    private function deleteParentsWhenNoAssignedDescendants(string $userId, PermissionAccess $access): void
    {
        $parent = $access->parent()->first();

        if (! $parent) {
            return;
        }

        $descendantIds = $parent->getAllIdArrayDescendants();
        $assignedCount = empty($descendantIds)
            ? 0
            : PermissionUser::query()
                ->where('users_id', $userId)
                ->whereIn('permission_accesses_id', $descendantIds)
                ->count();

        if ($assignedCount === 0) {
            PermissionUser::query()
                ->where('users_id', $userId)
                ->where('permission_accesses_id', $parent->id)
                ->delete();

            $this->deleteParentsWhenNoAssignedDescendants($userId, $parent);
        }
    }
}

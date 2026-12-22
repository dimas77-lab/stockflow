<?php

namespace App\Services;

use App\Models\PermissionAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PermissionAccessService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = [
        'permission_access_route_name',
        'permission_access_name',
        'permission_access_full_route_name',
        'permission_access_full_name',
    ];

    public function baseQuery(): Builder
    {
        return PermissionAccess::query()->orderBy('permission_access_full_route_name')->orderBy('id');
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
    public function store(array $data): PermissionAccess
    {
        $parentId = $data['parent_permission_accesses_id'] ?? null;

        $record = new PermissionAccess();
        $record->parent_permission_accesses_id = $parentId;
        $record->permission_access_route_name = $data['permission_access_route_name'] ?? null;
        $record->permission_access_name = $data['permission_access_name'] ?? null;
        $record->permission_access_child_number = $this->resolveChildNumber($parentId);
        $record->save();

        $this->refreshComputedFields($record);

        if (($data['submit_action'] ?? null) === 'saveWithBasic') {
            $this->saveWithBasicAll((string) $record->id);
        }

        return $record->fresh() ?? $record;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PermissionAccess $permissionAccess, array $data): PermissionAccess
    {
        $this->checkHasChild((string) $permissionAccess->id);

        $parentId = $data['parent_permission_accesses_id'] ?? null;

        $permissionAccess->parent_permission_accesses_id = $parentId;
        $permissionAccess->permission_access_route_name = $data['permission_access_route_name'] ?? $permissionAccess->permission_access_route_name;
        $permissionAccess->permission_access_name = $data['permission_access_name'] ?? $permissionAccess->permission_access_name;
        $permissionAccess->permission_access_child_number = $this->resolveChildNumber($parentId);
        $permissionAccess->save();

        $this->refreshComputedFields($permissionAccess);

        if (($data['submit_action'] ?? null) === 'saveWithBasic') {
            $this->saveWithBasicAll((string) $permissionAccess->id);
        }

        return $permissionAccess->fresh() ?? $permissionAccess;
    }

    public function destroy(PermissionAccess $permissionAccess): void
    {
        $this->checkHasChild((string) $permissionAccess->id);
        $permissionAccess->delete();
    }

    public function checkHasChild(string $id): void
    {
        $hasChild = PermissionAccess::query()
            ->where('parent_permission_accesses_id', $id)
            ->exists();

        if ($hasChild) {
            throw new \DomainException('Because this permission has sub-permissions');
        }
    }

    public function saveWithBasicAll(string $id): void
    {
        $this->saveCustomActions($id, [
            'index' => 'Index',
            'create' => 'Create',
            'store' => 'Store',
            'show' => 'Show',
            'edit' => 'Edit',
            'update' => 'Update',
            'destroy' => 'Destroy',
        ]);
    }

    /**
     * @param  array<string, string>  $actions  routeSuffix => displayName
     */
    public function saveCustomActions(string $id, array $actions): void
    {
        $parent = PermissionAccess::query()->findOrFail($id);

        foreach ($actions as $routeSuffix => $name) {
            $child = PermissionAccess::query()->updateOrCreate(
                [
                    'parent_permission_accesses_id' => $parent->id,
                    'permission_access_route_name' => $routeSuffix,
                ],
                [
                    'permission_access_name' => $name,
                    'permission_access_child_number' => ((int) $parent->permission_access_child_number) + 1,
                ],
            );

            $this->refreshComputedFields($child);
        }
    }

    private function resolveChildNumber(?string $parentId): int
    {
        if (! $parentId) {
            return 0;
        }

        $parent = PermissionAccess::query()->find($parentId);

        return $parent ? ((int) $parent->permission_access_child_number + 1) : 0;
    }

    private function refreshComputedFields(PermissionAccess $record): void
    {
        $record->permission_access_full_route_name = $record->showPermissionAccessRoute();
        $record->permission_access_full_name = $record->showPermissionAccessName();
        $record->save();
    }
}
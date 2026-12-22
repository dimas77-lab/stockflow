<?php

namespace App\Services;

use App\Models\PermissionFail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PermissionFailService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = [
        'users_id',
        'permission_accesses_id',
        'permission_fail_status',
        'permission_fail_current_route',
        'permission_fail_full_url',
    ];

    public function baseQuery(): Builder
    {
        return PermissionFail::query()->orderByDesc('created_at')->orderByDesc('id');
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
    public function store(array $data): PermissionFail
    {
        return $this->record(
            isset($data['users_id']) ? (string) $data['users_id'] : null,
            isset($data['permission_accesses_id']) ? (string) $data['permission_accesses_id'] : null,
            (string) ($data['permission_fail_status'] ?? '403'),
            $data['permission_fail_current_route'] ?? null,
            $data['permission_fail_full_url'] ?? null,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PermissionFail $permissionFail, array $data): PermissionFail
    {
        $permissionFail->fill([
            'users_id' => array_key_exists('users_id', $data) ? $data['users_id'] : $permissionFail->users_id,
            'permission_accesses_id' => array_key_exists('permission_accesses_id', $data) ? $data['permission_accesses_id'] : $permissionFail->permission_accesses_id,
            'permission_fail_status' => $data['permission_fail_status'] ?? $permissionFail->permission_fail_status,
            'permission_fail_current_route' => $data['permission_fail_current_route'] ?? $permissionFail->permission_fail_current_route,
            'permission_fail_full_url' => $data['permission_fail_full_url'] ?? $permissionFail->permission_fail_full_url,
            'hits' => $data['hits'] ?? $permissionFail->hits,
        ]);
        $permissionFail->save();

        return $permissionFail;
    }

    public function destroy(PermissionFail $permissionFail): void
    {
        $permissionFail->delete();
    }

    public function record(
        ?string $userId,
        ?string $permissionAccessId,
        string $status,
        ?string $route,
        ?string $fullUrl,
    ): PermissionFail {
        $fail = PermissionFail::query()->firstOrCreate(
            [
                'users_id' => $userId,
                'permission_accesses_id' => $permissionAccessId,
                'permission_fail_status' => $status,
                'permission_fail_current_route' => $route,
                'permission_fail_full_url' => $fullUrl,
            ],
            [
                'hits' => 1,
            ],
        );

        if (! $fail->wasRecentlyCreated) {
            $fail->increment('hits');
            $fail->refresh();
        }

        return $fail;
    }
}

<?php

namespace App\Services;

use App\Models\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class RoleService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['name', 'slug', 'description'];

    public function baseQuery(): Builder
    {
        return Role::query()->orderBy('name');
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
    public function store(array $data): Role
    {
        return Role::query()->create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'is_super_admin' => (bool) ($data['is_super_admin'] ?? false),
            'description' => $data['description'] ?? null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Role $role, array $data): Role
    {
        $role->fill([
            'name' => $data['name'] ?? $role->name,
            'slug' => Str::slug($data['name'] ?? $role->name),
            'is_super_admin' => array_key_exists('is_super_admin', $data) ? (bool) $data['is_super_admin'] : $role->is_super_admin,
            'description' => array_key_exists('description', $data) ? $data['description'] : $role->description,
        ]);
        $role->save();

        return $role;
    }

    public function destroy(Role $role): void
    {
        $role->delete();
    }
}

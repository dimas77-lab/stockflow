<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserService
{
    /**
     * @var list<string>
     */
    private const SEARCHABLE = ['name', 'email'];

    public function __construct(
        private readonly PermissionUserService $permissionUserService,
    ) {}

    public function baseQuery(): Builder
    {
        return User::query()->with('role')->orderBy('name');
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
    public function store(array $data): User
    {
        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => isset($data['password']) ? Hash::make((string) $data['password']) : $data['password_hash'] ?? Hash::make('password'),
                'roles_id' => $data['roles_id'] ?? null,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);

            if ($user->roles_id) {
                $this->permissionUserService->sync((string) $user->id);
            }

            return $user->fresh(['role']) ?? $user;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $oldRoleId = $user->roles_id;

            $payload = [
                'name' => $data['name'] ?? $user->name,
                'email' => $data['email'] ?? $user->email,
                'roles_id' => array_key_exists('roles_id', $data) ? $data['roles_id'] : $user->roles_id,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : $user->is_active,
            ];

            if (! empty($data['password'])) {
                $payload['password'] = Hash::make((string) $data['password']);
            }

            $user->fill($payload);
            $user->save();

            if ($oldRoleId !== $user->roles_id) {
                $this->permissionUserService->sync((string) $user->id);
            }

            return $user->fresh(['role']) ?? $user;
        });
    }

    public function destroy(User $user): void
    {
        $user->delete();
    }

    public function deactivate(User $user): User
    {
        $user->forceFill(['is_active' => false])->save();

        return $user->fresh(['role']) ?? $user;
    }

    /**
     * Helper for tinker/seeder: create a user and attach role by slug, then sync permissions.
     *
     * @param  array<string, mixed>  $data
     */
    public function createUserWithRole(array $data, string $roleSlug): User
    {
        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        $data['roles_id'] = $role->id;

        return $this->store($data);
    }
}

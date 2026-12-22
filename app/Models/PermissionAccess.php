<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PermissionAccess extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'parent_permission_accesses_id',
        'permission_access_route_name',
        'permission_access_name',
        'permission_access_child_number',
        'permission_access_full_route_name',
        'permission_access_full_name',
    ];

    protected function casts(): array
    {
        return [
            'permission_access_child_number' => 'integer',
        ];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_permission_accesses_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_permission_accesses_id');
    }

    public function permissionRoles(): HasMany
    {
        return $this->hasMany(PermissionRole::class, 'permission_accesses_id');
    }

    public function permissionUsers(): HasMany
    {
        return $this->hasMany(PermissionUser::class, 'permission_accesses_id');
    }

    /**
     * @return array<int, self>
     */
    public function getAllDescendants(): array
    {
        $descendants = [];

        foreach ($this->children()->get() as $child) {
            $descendants[] = $child;
            $descendants = array_merge($descendants, $child->getAllDescendants());
        }

        return $descendants;
    }

    /**
     * @return array<int, string>
     */
    public function getAllIdArrayDescendants(): array
    {
        return array_values(array_map(
            static fn (self $item): string => (string) $item->id,
            $this->getAllDescendants(),
        ));
    }

    /**
     * @return array<int, self>
     */
    public function getAllAncestors(): array
    {
        $ancestors = [];
        $parent = $this->parent()->first();

        if ($parent) {
            $ancestors[] = $parent;
            $ancestors = array_merge($ancestors, $parent->getAllAncestors());
        }

        return $ancestors;
    }

    public function showPermissionAccessRoute(): string
    {
        $parts = array_map(
            static fn (self $item): string => (string) $item->permission_access_route_name,
            array_reverse($this->getAllAncestors()),
        );
        $parts[] = (string) $this->permission_access_route_name;

        return implode('.', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }

    public function showPermissionAccessName(): string
    {
        $parts = array_map(
            static fn (self $item): string => (string) $item->permission_access_name,
            array_reverse($this->getAllAncestors()),
        );
        $parts[] = (string) $this->permission_access_name;

        return implode(' > ', array_filter($parts, static fn (string $part): bool => $part !== ''));
    }
}

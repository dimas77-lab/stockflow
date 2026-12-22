<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'name',
        'slug',
        'is_super_admin',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'roles_id');
    }

    public function permissionRoles(): HasMany
    {
        return $this->hasMany(PermissionRole::class, 'roles_id');
    }

    public function permissionAccesses(): BelongsToMany
    {
        return $this->belongsToMany(PermissionAccess::class, 'permission_roles', 'roles_id', 'permission_accesses_id');
    }
}

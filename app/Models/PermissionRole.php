<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermissionRole extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'roles_id',
        'permission_accesses_id',
    ];

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'roles_id');
    }

    public function permissionAccess(): BelongsTo
    {
        return $this->belongsTo(PermissionAccess::class, 'permission_accesses_id');
    }
}

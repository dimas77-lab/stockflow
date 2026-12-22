<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermissionUser extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'users_id',
        'permission_accesses_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function permissionAccess(): BelongsTo
    {
        return $this->belongsTo(PermissionAccess::class, 'permission_accesses_id');
    }
}

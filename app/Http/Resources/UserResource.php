<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'roles_id' => $this->roles_id,
            'role' => $this->whenLoaded('role', fn () => [
                'id' => (string) $this->role->id,
                'name' => $this->role->name,
                'slug' => $this->role->slug,
                'is_super_admin' => (bool) $this->role->is_super_admin,
            ]),
            'permission_accesses' => PermissionAccessResource::collection($this->whenLoaded('permissionAccesses')),
            'is_active' => (bool) $this->is_active,
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

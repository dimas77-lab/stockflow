<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class PermissionFailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'users_id' => $this->users_id,
            'permission_accesses_id' => $this->permission_accesses_id,
            'permission_fail_status' => $this->permission_fail_status,
            'permission_fail_current_route' => $this->permission_fail_current_route,
            'permission_fail_full_url' => $this->permission_fail_full_url,
            'hits' => (int) $this->hits,
            'user' => $this->whenLoaded('user', fn () => new UserResource($this->user)),
            'permission_access' => $this->whenLoaded('permissionAccess', fn () => new PermissionAccessResource($this->permissionAccess)),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\ExportLog */
class PermissionAccessResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (string) $this->id,
            'parent_permission_accesses_id' => $this->parent_permission_accesses_id,
            'permission_access_route_name' => $this->permission_access_route_name,
            'permission_access_name' => $this->permission_access_name,
            'permission_access_child_number' => (int) $this->permission_access_child_number,
            'permission_access_full_route_name' => $this->permission_access_full_route_name,
            'permission_access_full_name' => $this->permission_access_full_name,
            'parent' => $this->whenLoaded('parent', fn () => new self($this->parent)),
            'children' => self::collection($this->whenLoaded('children')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

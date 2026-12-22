<?php

namespace App\Http\Requests;

use App\Models\PermissionAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionAccessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $routeModel = $this->route('permission_access') ?? $this->route('permissionAccess');
        $id = $routeModel instanceof PermissionAccess ? $routeModel->id : $routeModel;

        return [
            'parent_permission_accesses_id' => ['nullable', 'string', 'exists:permission_accesses,id'],
            'permission_access_route_name' => ['required', 'string', 'max:255'],
            'permission_access_name' => ['required', 'string', 'max:255'],
            'submit_action' => ['nullable', 'string', 'max:50'],
        ];
    }
}
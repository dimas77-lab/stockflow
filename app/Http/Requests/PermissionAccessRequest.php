<?php

namespace App\Http\Requests;

use App\Models\PermissionAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PermissionAccessRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('permission_access_name');

        if (! is_string($name)) {
            return;
        }

        $parentId = $this->input('parent_permission_accesses_id');
        $parentRoute = $parentId
            ? PermissionAccess::query()->whereKey($parentId)->value('permission_access_full_route_name')
            : null;
        $routeName = Str::slug($name);
        $fullRouteName = implode('.', array_filter([$parentRoute, $routeName]));

        $this->merge([
            'permission_access_route_name' => $routeName,
            'permission_access_full_route_name' => $fullRouteName,
        ]);
    }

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
            'permission_access_full_route_name' => [
                'required',
                'string',
                'max:255',
                $id ? Rule::unique('permission_accesses', 'permission_access_full_route_name')->ignore($id) : Rule::unique('permission_accesses', 'permission_access_full_route_name'),
            ],
            'submit_action' => ['nullable', 'string', 'max:50'],
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $roles = $this->roleService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 10));

        return RoleResource::collection($roles)->response();
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $role = $this->roleService->store($request->validated());

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function show(Role $role): JsonResponse
    {
        return (new RoleResource($role->load('permissionAccesses')))->response();
    }

    public function update(RoleRequest $request, Role $role): JsonResponse
    {
        $role = $this->roleService->update($role, $request->validated());

        return (new RoleResource($role))->response();
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->roleService->destroy($role);

        return response()->json(['message' => 'Role deleted.']);
    }
}

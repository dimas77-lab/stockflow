<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PermissionAccessRequest;
use App\Http\Resources\PermissionAccessResource;
use App\Models\PermissionAccess;
use App\Services\PermissionAccessService;
use App\Services\PermissionRoleService;
use App\Services\PermissionUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionAccessController extends Controller
{
    public function __construct(
        private readonly PermissionAccessService $permissionAccessService,
        private readonly PermissionRoleService $permissionRoleService,
        private readonly PermissionUserService $permissionUserService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->permissionAccessService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 50));

        return PermissionAccessResource::collection($items)->response();
    }

    public function store(PermissionAccessRequest $request): JsonResponse
    {
        $item = $this->permissionAccessService->store($request->validated());

        return (new PermissionAccessResource($item))->response()->setStatusCode(201);
    }

    public function show(PermissionAccess $permissionAccess): JsonResponse
    {
        return (new PermissionAccessResource($permissionAccess->load(['parent', 'children'])))->response();
    }

    public function update(PermissionAccessRequest $request, PermissionAccess $permissionAccess): JsonResponse
    {
        try {
            $item = $this->permissionAccessService->update($permissionAccess, $request->validated());
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return (new PermissionAccessResource($item))->response();
    }

    public function destroy(PermissionAccess $permissionAccess): JsonResponse
    {
        try {
            $this->permissionAccessService->destroy($permissionAccess);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => 'Permission access deleted.']);
    }

    public function toggleRole(Request $request, PermissionAccess $permissionAccess): JsonResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'string', 'exists:roles,id'],
        ]);

        $this->permissionRoleService->toggleWithTree($data['role_id'], (string) $permissionAccess->id);

        return response()->json(['message' => 'Role permission toggled.']);
    }

    public function toggleUser(Request $request, PermissionAccess $permissionAccess): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'string', 'exists:users,id'],
        ]);

        $this->permissionUserService->toggleWithTree($data['user_id'], (string) $permissionAccess->id);

        return response()->json(['message' => 'User permission toggled.']);
    }
}

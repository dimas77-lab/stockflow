<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\PermissionFailResource;
use App\Models\PermissionFail;
use App\Services\PermissionFailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PermissionFailController extends Controller
{
    public function __construct(
        private readonly PermissionFailService $permissionFailService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $items = $this->permissionFailService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 10));

        return PermissionFailResource::collection($items)->response();
    }

    public function show(PermissionFail $permissionFail): JsonResponse
    {
        return (new PermissionFailResource($permissionFail->load(['user', 'permissionAccess'])))->response();
    }

    public function destroy(PermissionFail $permissionFail): JsonResponse
    {
        $this->permissionFailService->destroy($permissionFail);

        return response()->json(['message' => 'Permission fail deleted.']);
    }
}

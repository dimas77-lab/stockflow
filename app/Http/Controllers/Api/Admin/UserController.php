<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $users = $this->userService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 10));

        return UserResource::collection($users)->response();
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = $this->userService->store($request->validated());

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(User $user): JsonResponse
    {
        return (new UserResource($user->load(['role', 'permissionAccesses'])))->response();
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        $user = $this->userService->update($user, $request->validated());

        return (new UserResource($user))->response();
    }

    public function destroy(User $user): JsonResponse
    {
        $this->userService->deactivate($user);

        return response()->json(['message' => 'User deactivated.']);
    }
}

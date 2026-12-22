<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PermissionAccessRequest;
use App\Models\PermissionAccess;
use App\Services\PermissionAccessService;
use App\Services\RoleService;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PermissionAccessController extends Controller
{
    public function __construct(
        private readonly PermissionAccessService $permissionAccessService,
        private readonly RoleService $roleService,
        private readonly UserService $userService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/PermissionAccess/Index', [
            'permissionAccesses' => $this->permissionAccessService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 50)),
            'roles' => $this->roleService->all(),
            'users' => $this->userService->paginate($request->string('user_search')->toString() ?: null, 25)->getCollection(),
            'filters' => $request->only(['search', 'user_search']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/PermissionAccess/Form', [
            'permissionAccess' => null,
            'parents' => $this->permissionAccessService->all(),
        ]);
    }

    public function store(PermissionAccessRequest $request): RedirectResponse
    {
        $this->permissionAccessService->store($request->validated());

        return redirect()->route('admin.permission-access.index')->with('success', 'Permission access created.');
    }

    public function edit(PermissionAccess $permissionAccess): Response
    {
        return Inertia::render('Admin/PermissionAccess/Form', [
            'permissionAccess' => $permissionAccess,
            'parents' => $this->permissionAccessService->all(),
        ]);
    }

    public function update(PermissionAccessRequest $request, PermissionAccess $permissionAccess): RedirectResponse
    {
        try {
            $this->permissionAccessService->update($permissionAccess, $request->validated());
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.permission-access.index')->with('success', 'Permission access updated.');
    }

    public function destroy(PermissionAccess $permissionAccess): RedirectResponse
    {
        try {
            $this->permissionAccessService->destroy($permissionAccess);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Permission access deleted.');
    }
}

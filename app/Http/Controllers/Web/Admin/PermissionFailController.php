<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermissionFail;
use App\Services\PermissionFailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PermissionFailController extends Controller
{
    public function __construct(
        private readonly PermissionFailService $permissionFailService,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Admin/PermissionFail/Index', [
            'permissionFails' => $this->permissionFailService->paginate($request->string('search')->toString() ?: null, (int) $request->integer('per_page', 10)),
            'filters' => $request->only(['search']),
        ]);
    }

    public function destroy(PermissionFail $permissionFail): RedirectResponse
    {
        $this->permissionFailService->destroy($permissionFail);

        return back()->with('success', 'Permission fail deleted.');
    }
}

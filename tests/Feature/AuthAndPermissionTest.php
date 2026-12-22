<?php

use App\Models\PermissionAccess;
use App\Models\PermissionFail;
use App\Models\PermissionRole;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionRoleService;
use App\Services\RoleService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Hash;

test('sanctum login issues a usable bearer token', function () {
    User::factory()->create(['email' => 'api-user@example.com']);

    $response = $this->postJson('/api/login', [
        'email' => 'api-user@example.com',
        'password' => 'password',
        'device_name' => 'feature-test',
    ]);

    $response->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonStructure(['token', 'user' => ['id', 'email']]);

    $this->withToken($response->json('token'))
        ->postJson('/api/logout')
        ->assertOk()
        ->assertJsonPath('message', 'Logged out.');
});

test('welcome and web login routes render and authenticate successfully', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('d', 32))]);
    $this->withoutVite();

    $this->get('/')->assertOk();
    $this->get('/login')->assertOk();

    $user = User::factory()->create(['email' => 'web-user@example.com']);

    $this->post('/login', [
        'email' => 'web-user@example.com',
        'password' => 'password',
    ])->assertRedirect();

    $this->assertAuthenticatedAs($user);
});

test('public web and api registration are disabled', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register', [
        'name' => 'New User',
        'email' => 'new-user@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertNotFound();
    $this->postJson('/api/register', [
        'name' => 'New User',
        'email' => 'new-user@example.com',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ])->assertNotFound();

    $this->assertDatabaseMissing('users', ['email' => 'new-user@example.com']);
});

test('permission middleware logs denials with the same route key for web and api', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);

    $role = Role::factory()->create(['slug' => 'sales']);
    $user = User::factory()->create(['roles_id' => $role->id]);
    $access = PermissionAccess::factory()->create([
        'permission_access_full_route_name' => 'products.index',
    ]);

    $this->actingAs($user)->getJson('/api/products')->assertForbidden();
    $this->get('/products')->assertForbidden();

    $failures = PermissionFail::query()
        ->where('users_id', $user->id)
        ->where('permission_accesses_id', $access->id)
        ->where('permission_fail_status', '403')
        ->get();

    expect($failures)->toHaveCount(2)
        ->and($failures->pluck('permission_fail_current_route')->unique()->all())->toBe(['products.index']);
});

test('permission middleware hides named routes missing from the permission registry', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('b', 32))]);

    $role = Role::factory()->create(['slug' => 'sales']);
    $user = User::factory()->create(['roles_id' => $role->id]);

    $this->actingAs($user)
        ->get('/admin/permission-access')
        ->assertNotFound();
    $this->getJson('/api/admin/permission-access')->assertNotFound();

    $this->assertDatabaseHas('permission_fails', [
        'users_id' => $user->id,
        'permission_accesses_id' => null,
        'permission_fail_status' => '404',
        'permission_fail_current_route' => 'admin.permission-access.index',
    ]);
});

test('route permission seed maps roles and users and blocks a sales user from admin routes', function () {
    config(['app.key' => 'base64:'.base64_encode(str_repeat('c', 32))]);

    $this->seed([RolePermissionSeeder::class, DemoDataSeeder::class]);

    $adminRole = Role::query()->where('slug', 'admin')->firstOrFail();
    $salesRole = Role::query()->where('slug', 'sales')->firstOrFail();
    $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();
    $sales = User::query()->where('email', 'sales@example.com')->firstOrFail();
    $adminAccess = PermissionAccess::query()
        ->where('permission_access_full_route_name', 'admin.permission-access.index')
        ->firstOrFail();
    $productAccess = PermissionAccess::query()
        ->where('permission_access_full_route_name', 'products.index')
        ->firstOrFail();

    $this->assertDatabaseHas('permission_roles', [
        'roles_id' => $adminRole->id,
        'permission_accesses_id' => $adminAccess->id,
    ]);
    $this->assertDatabaseMissing('permission_roles', [
        'roles_id' => $salesRole->id,
        'permission_accesses_id' => $adminAccess->id,
    ]);
    $this->assertDatabaseHas('permission_users', [
        'users_id' => $sales->id,
        'permission_accesses_id' => $productAccess->id,
    ]);
    $this->assertDatabaseMissing('permission_users', [
        'users_id' => $sales->id,
        'permission_accesses_id' => $adminAccess->id,
    ]);
    expect(Hash::check('password', (string) $sales->password))->toBeFalse();

    $this->actingAs($admin)
        ->getJson('/api/admin/roles/'.$salesRole->id)
        ->assertOk()
        ->assertJsonStructure(['data' => ['permission_accesses']]);
    $this->getJson('/api/admin/users/'.$sales->id)
        ->assertOk()
        ->assertJsonStructure(['data' => ['permission_accesses']]);

    $this->actingAs($sales)->get('/admin/permission-access')->assertForbidden();
});

test('assigning route permissions is repeatable and synchronizes current role users', function () {
    $role = Role::factory()->create(['slug' => 'warehouse']);
    $user = User::factory()->create(['roles_id' => $role->id]);
    $access = PermissionAccess::factory()->create([
        'permission_access_full_route_name' => 'products.index',
        'permission_access_route_name' => 'index',
    ]);

    $service = app(PermissionRoleService::class);
    $service->assignByRouteNames((string) $role->id, ['products.index']);
    $service->assignByRouteNames((string) $role->id, ['products.index']);

    expect(PermissionRole::query()
        ->where('roles_id', $role->id)
        ->where('permission_accesses_id', $access->id)
        ->count())->toBe(1);
    $this->assertDatabaseHas('permission_users', [
        'users_id' => $user->id,
        'permission_accesses_id' => $access->id,
    ]);
});

test('role slug is generated from its display name', function () {
    $role = app(RoleService::class)->store([
        'name' => 'Warehouse Support',
        'slug' => 'manually-entered',
    ]);

    expect($role->slug)->toBe('warehouse-support');
});

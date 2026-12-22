<?php

use App\Models\PermissionAccess;
use App\Models\PermissionFail;
use App\Models\Role;
use App\Models\User;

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

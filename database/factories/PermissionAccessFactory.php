<?php

namespace Database\Factories;

use App\Models\PermissionAccess;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PermissionAccess>
 */
class PermissionAccessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $routeName = fake()->unique()->slug(2);
        $name = fake()->words(2, true);

        return [
            'parent_permission_accesses_id' => null,
            'permission_access_route_name' => $routeName,
            'permission_access_name' => $name,
            'permission_access_child_number' => 0,
            'permission_access_full_route_name' => $routeName,
            'permission_access_full_name' => $name,
        ];
    }
}

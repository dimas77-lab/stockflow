<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    private function isAdmin(User $user): bool
    {
        return (bool) ($user->role?->is_super_admin ?? false);
    }

    private function isWarehouse(User $user): bool
    {
        return $user->role?->slug === 'warehouse';
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $this->isWarehouse($user) || $user->role?->slug === 'sales';
    }

    public function view(User $user, Product $product): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $this->isWarehouse($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->isAdmin($user) || $this->isWarehouse($user);
    }

    public function delete(User $user, Product $product): bool
    {
        return $this->isAdmin($user) || $this->isWarehouse($user);
    }

    public function stockIn(User $user, Product $product): bool
    {
        return $this->isAdmin($user) || $this->isWarehouse($user);
    }
}

<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    private function isAdmin(User $user): bool
    {
        return (bool) ($user->role?->is_super_admin ?? false);
    }

    private function isSales(User $user): bool
    {
        return $user->role?->slug === 'sales';
    }

    private function isWarehouse(User $user): bool
    {
        return $user->role?->slug === 'warehouse';
    }

    public function viewAny(User $user): bool
    {
        return $this->isAdmin($user) || $this->isSales($user) || $this->isWarehouse($user);
    }

    public function view(User $user, Order $order): bool
    {
        if ($this->isAdmin($user) || $this->isWarehouse($user)) {
            return true;
        }

        return $this->isSales($user) && (string) $order->user_id === (string) $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isAdmin($user) || $this->isSales($user);
    }

    public function update(User $user, Order $order): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->isSales($user)
            && (string) $order->user_id === (string) $user->id
            && $order->status === OrderStatus::Draft;
    }

    public function confirm(User $user, Order $order): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->isSales($user)
            && (string) $order->user_id === (string) $user->id
            && $order->status === OrderStatus::Draft;
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->isSales($user)
            && (string) $order->user_id === (string) $user->id
            && in_array($order->status, [OrderStatus::Draft, OrderStatus::Confirmed], true);
    }

    public function fulfil(User $user, Order $order): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        return $this->isWarehouse($user) && $order->status === OrderStatus::Confirmed;
    }
}

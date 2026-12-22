<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) ($user->role?->is_super_admin ?? false);
    }

    public function view(User $user, User $model): bool
    {
        return $this->viewAny($user) || $user->id === $model->id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, User $model): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, User $model): bool
    {
        return $this->viewAny($user) && $user->id !== $model->id;
    }
}

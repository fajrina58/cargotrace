<?php

namespace App\Policies;

use App\Models\Location;
use App\Models\User;

class LocationPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Location $location): bool
    {
        return true;
    }

    /**
     * Determine whether the user can create models (Admin only).
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the model (Admin only).
     */
    public function update(User $user, Location $location): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the model (Admin only).
     */
    public function delete(User $user, Location $location): bool
    {
        return $user->isAdmin();
    }
}

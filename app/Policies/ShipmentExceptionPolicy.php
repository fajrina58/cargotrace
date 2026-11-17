<?php

namespace App\Policies;

use App\Models\ShipmentException;
use App\Models\User;

class ShipmentExceptionPolicy
{
    /**
     * Determine whether the user can view the exception details.
     */
    public function view(User $user, ShipmentException $exception): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $exception->shipment->customer_id === $user->id;
    }

    /**
     * Determine whether the user can update the exception status or resolution notes.
     */
    public function update(User $user, ShipmentException $exception): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Determine whether the user can delete the exception record (Admin only).
     */
    public function delete(User $user, ShipmentException $exception): bool
    {
        return $user->isAdmin();
    }
}

<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Determine whether the user can view any shipments.
     * Note: Controller / Service layer scopes the list based on user role.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the specific shipment.
     * Customer can ONLY view if they are the owner (customer_id matches).
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->isAdmin() || $user->isOperator()) {
            return true;
        }

        return $user->id === $shipment->customer_id;
    }

    /**
     * Determine whether the user can create shipments (Operator or Admin).
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Determine whether the user can update the shipment (Operator or Admin).
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin() || $user->isOperator();
    }

    /**
     * Determine whether the user can soft-delete the shipment (Admin only).
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view tracking stream & timeline.
     * Customers can view only their own shipments; Operators and Admins can view any.
     */
    public function viewTracking(User $user, Shipment $shipment): bool
    {
        return $this->view($user, $shipment);
    }

    /**
     * Determine whether the user can add new tracking checkpoint events.
     * Only Operators and Admins can log checkpoints, and the shipment must not be soft-deleted.
     */
    public function addTracking(User $user, Shipment $shipment): bool
    {
        return ($user->isAdmin() || $user->isOperator()) && ! $shipment->trashed();
    }

    /**
     * Determine whether the user can transition shipment status.
     * Only Operators and Admins can transition status, and terminal status cannot transition.
     */
    public function transitionStatus(User $user, Shipment $shipment): bool
    {
        if (! ($user->isAdmin() || $user->isOperator())) {
            return false;
        }

        if ($shipment->trashed() || $shipment->current_status->isTerminal()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can update ETA and recalculate delay metrics.
     */
    public function updateEta(User $user, Shipment $shipment): bool
    {
        return ($user->isAdmin() || $user->isOperator()) && ! $shipment->trashed();
    }

    /**
     * Determine whether the user can view exceptions for this shipment.
     */
    public function viewExceptions(User $user, Shipment $shipment): bool
    {
        return $this->view($user, $shipment);
    }

    /**
     * Determine whether the user can report exceptions on this shipment.
     */
    public function reportException(User $user, Shipment $shipment): bool
    {
        return ($user->isAdmin() || $user->isOperator()) && ! $shipment->trashed();
    }
}

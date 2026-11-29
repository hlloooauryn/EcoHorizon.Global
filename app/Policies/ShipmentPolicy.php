<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->canManageShipments() || $user->isCustomer();
    }

    /**
     * Determine whether the user can view the model.
     * Admin and Operator can view any shipment.
     * Customers can ONLY view shipments assigned to their account.
     */
    public function view(User $user, Shipment $shipment): bool
    {
        if ($user->canManageShipments()) {
            return true;
        }

        return $user->isCustomer() && $shipment->customer_user_id === $user->id;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Shipment $shipment): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can record tracking events.
     */
    public function recordEvent(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }

    /**
     * Determine whether the user can create or resolve exceptions.
     */
    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $user->canManageShipments();
    }
}


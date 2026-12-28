<?php

namespace Modules\Billing\Policies;

use App\Models\User;
use Modules\Billing\Models\VehicleSubscription;
use Illuminate\Auth\Access\HandlesAuthorization;

class VehicleSubscriptionPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_vehicle::subscription');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('view_vehicle::subscription');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_vehicle::subscription');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('update_vehicle::subscription');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('delete_vehicle::subscription');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_vehicle::subscription');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('force_delete_vehicle::subscription');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_vehicle::subscription');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('restore_vehicle::subscription');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_vehicle::subscription');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, VehicleSubscription $vehicleSubscription): bool
    {
        return $user->can('replicate_vehicle::subscription');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_vehicle::subscription');
    }
}

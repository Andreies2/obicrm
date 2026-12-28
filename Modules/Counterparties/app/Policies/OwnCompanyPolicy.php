<?php

namespace Modules\Counterparties\Policies;

use App\Models\User;
use Modules\Counterparties\Models\OwnCompany;
use Illuminate\Auth\Access\HandlesAuthorization;

class OwnCompanyPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_own::company');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('view_own::company');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_own::company');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('update_own::company');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('delete_own::company');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_own::company');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('force_delete_own::company');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_own::company');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('restore_own::company');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_own::company');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, OwnCompany $ownCompany): bool
    {
        return $user->can('replicate_own::company');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_own::company');
    }
}

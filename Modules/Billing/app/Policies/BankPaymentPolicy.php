<?php

namespace Modules\Billing\Policies;

use App\Models\User;
use Modules\Billing\Models\BankPayment;
use Illuminate\Auth\Access\HandlesAuthorization;

class BankPaymentPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_bank::payment');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('view_bank::payment');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_bank::payment');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('update_bank::payment');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('delete_bank::payment');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_bank::payment');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('force_delete_bank::payment');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_bank::payment');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('restore_bank::payment');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_bank::payment');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, BankPayment $bankPayment): bool
    {
        return $user->can('replicate_bank::payment');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_bank::payment');
    }
}

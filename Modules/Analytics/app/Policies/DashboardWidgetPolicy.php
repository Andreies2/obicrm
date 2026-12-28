<?php

namespace Modules\Analytics\Policies;

use App\Models\User;
use Modules\Analytics\Models\DashboardWidget;
use Illuminate\Auth\Access\HandlesAuthorization;

class DashboardWidgetPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_dashboard::widget');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('view_dashboard::widget');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_dashboard::widget');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('update_dashboard::widget');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('delete_dashboard::widget');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_dashboard::widget');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('force_delete_dashboard::widget');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_dashboard::widget');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('restore_dashboard::widget');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_dashboard::widget');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DashboardWidget $dashboardWidget): bool
    {
        return $user->can('replicate_dashboard::widget');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_dashboard::widget');
    }
}

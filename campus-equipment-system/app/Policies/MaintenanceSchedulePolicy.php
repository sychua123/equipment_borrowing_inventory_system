<?php

namespace App\Policies;

use App\Models\MaintenanceSchedule;
use App\Models\User;

class MaintenanceSchedulePolicy
{
    /**
     * Determine whether the user can view all maintenance schedules.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view a maintenance schedule.
     */
    public function view(
        User $user,
        MaintenanceSchedule $maintenanceSchedule
    ): bool {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create maintenance schedules.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update a maintenance schedule.
     */
    public function update(
        User $user,
        MaintenanceSchedule $maintenanceSchedule
    ): bool {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can change schedule status.
     */
    public function updateStatus(
        User $user,
        MaintenanceSchedule $maintenanceSchedule
    ): bool {
        return $user->isAdmin();
    }
}

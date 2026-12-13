<?php

namespace App\Policies;

use App\Models\MaintenanceRecord;
use App\Models\User;

class MaintenanceRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, MaintenanceRecord $maintenanceRecord): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function start(User $user, MaintenanceRecord $maintenanceRecord): bool
    {
        return $user->isAdmin();
    }

    public function complete(User $user, MaintenanceRecord $maintenanceRecord): bool
    {
        return $user->isAdmin();
    }

    public function retrySync(User $user, MaintenanceRecord $maintenanceRecord): bool
    {
        return $user->isAdmin();
    }

    public function retryDamageFineSync(
        User $user,
        MaintenanceRecord $maintenanceRecord
    ): bool {
        return $user->isAdmin();
    }
}

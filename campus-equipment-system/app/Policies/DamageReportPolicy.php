<?php

namespace App\Policies;

use App\Models\DamageReport;
use App\Models\User;

class DamageReportPolicy
{
    /**
     * Determine whether the user can view all damage reports.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view a damage report.
     */
    public function view(User $user, DamageReport $damageReport): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create damage reports.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can upload evidence.
     */
    public function uploadEvidence(
        User $user,
        DamageReport $damageReport
    ): bool {
        return $user->isAdmin();
    }
}

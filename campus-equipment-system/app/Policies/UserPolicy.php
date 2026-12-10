<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->isAdmin() || $actor->isStaff();
    }

    public function createWithRole(User $actor, string $targetRole): bool
    {
        if ($actor->isAdmin()) {
            return in_array($targetRole, ['staff', 'student'], true);
        }

        if ($actor->isStaff()) {
            return $targetRole === 'student';
        }

        return false;
    }

    public function update(User $actor, User $target): bool
    {
        if ($target->isAdmin()) {
            return false;
        }

        if ($actor->isAdmin()) {
            return in_array($target->role, ['staff', 'student'], true);
        }

        if ($actor->isStaff()) {
            return $target->isStudent();
        }

        return false;
    }

    public function toggleActive(User $actor, User $target): bool
    {

        if ($actor->id === $target->id || $target->isAdmin()) {
            return false;
        }

        if ($actor->isAdmin()) {
            return in_array($target->role, ['staff', 'student'], true);
        }

        if ($actor->isStaff()) {
            return $target->isStudent();
        }

        return false;
    }
}
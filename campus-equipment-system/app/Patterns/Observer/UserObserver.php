<?php

namespace App\Patterns\Observer;

use App\Models\User;

/**
 * Observer interface: every observer reacts to user lifecycle & status changes.
 */
interface UserObserver
{
    public function update(
        User $targetUser,
        string $event, // 'created', 'updated', 'deactivated', 'activated'
        ?User $performedBy = null,
        array $changes = []
    ): void;
}
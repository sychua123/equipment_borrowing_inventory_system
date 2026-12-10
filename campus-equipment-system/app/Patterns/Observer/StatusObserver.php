<?php

namespace App\Patterns\Observer;

use App\Models\Equipment;

/**
 * Observer interface: every observer reacts to an equipment status change.
 */
interface StatusObserver
{
    public function update(
        Equipment $equipment,
        string $oldStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $remarks
    ): void;
}
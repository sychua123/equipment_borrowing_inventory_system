<?php

namespace App\Patterns\Observer;

use App\Models\Equipment;
use App\Models\EquipmentStatusHistory;

class StatusHistoryObserver implements StatusObserver
{
    public function update(Equipment $equipment, string $oldStatus, string $newStatus, ?int $changedBy, ?string $remarks): void
    {
        EquipmentStatusHistory::create([
            'equipment_id' => $equipment->id,
            'changed_by' => $changedBy,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'remarks' => $remarks,
            'changed_at' => now(),
        ]);
    }
}
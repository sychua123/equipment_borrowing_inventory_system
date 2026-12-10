<?php

namespace App\Services\Maintenance\Types;

use App\Models\MaintenanceRecord;
use App\Models\RepairRecord;
use App\Services\Maintenance\Templates\MaintenanceTemplate;
use InvalidArgumentException;

class CorrectiveMaintenance extends MaintenanceTemplate
{
    /**
     * Identify this as corrective maintenance.
     */
    protected function getMaintenanceType(): string
    {
        return 'corrective';
    }

    /**
     * Perform corrective repair procedure.
     */
    protected function performSpecificMaintenance(
        MaintenanceRecord $record,
        array $details,
        ?int $performedBy
    ): string {

        if (empty($details['repair_description'])) {
            throw new InvalidArgumentException(
                'Repair description is required.'
            );
        }

        if (!isset($details['repair_cost']) ||
            !is_numeric($details['repair_cost']) ||
            $details['repair_cost'] < 0) {

            throw new InvalidArgumentException(
                'A valid repair cost is required.'
            );
        }

        if (!in_array(
            $details['repair_outcome'] ?? null,
            ['successful', 'unsuccessful'],
            true
        )) {
            throw new InvalidArgumentException(
                'A valid repair outcome is required.'
            );
        }

        // Determine the repair completion time.
        $completedAt = now();

        // Create a repair record.
        RepairRecord::create([
            'maintenance_record_id' => $record->id,
            'performed_by' => $performedBy,
            'repair_description' => $details['repair_description'],
            'repair_cost' => $details['repair_cost'],
            'start_date' => $record->start_date,
            'completion_date' => $completedAt,
            'repair_outcome' => $details['repair_outcome'],
            'remarks' => $details['remarks'] ?? null,
        ]);

        // Determine the final maintenance status.
        if ($details['repair_outcome'] === 'successful') {
            return 'repaired';
        }

        return 'cannot_repair';
    }
}

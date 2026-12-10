<?php

namespace App\Services\Maintenance\Types;

use App\Models\MaintenanceRecord;
use App\Services\Maintenance\Templates\MaintenanceTemplate;
use InvalidArgumentException;

class PreventiveMaintenance extends MaintenanceTemplate
{
    /**
     * Identify this as preventive maintenance.
     */
    protected function getMaintenanceType(): string
    {
        return 'preventive';
    }

    /**
     * Perform preventive inspection and servicing.
     */
    protected function performSpecificMaintenance(
        MaintenanceRecord $record,
        array $details,
        ?int $performedBy
    ): string {

        // Retrieve the related maintenance schedule.
        $schedule = $record->maintenanceSchedule;

        if (!$schedule) {
            throw new InvalidArgumentException(
                'Preventive maintenance requires a maintenance schedule.'
            );
        }

        if ($schedule->status !== 'active') {
            throw new InvalidArgumentException(
                'The maintenance schedule is inactive.'
            );
        }

        if (empty($details['inspection_result'])) {
            throw new InvalidArgumentException(
                'Inspection result is required.'
            );
        }

        // Calculate the next maintenance date.
        $completedAt = now();

        $nextMaintenanceDate = $completedAt->copy()
            ->addMonths($schedule->interval_months);

        // Update the maintenance schedule.
        $schedule->last_maintenance_date = $completedAt->toDateString();

        $schedule->next_maintenance_date =
            $nextMaintenanceDate->toDateString();

        $schedule->save();

        // Record inspection result in maintenance remarks.
        $record->remarks = $details['inspection_result'];

        // Preventive maintenance has been completed.
        return 'repaired';
    }
}

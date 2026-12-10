<?php

namespace App\Services\Maintenance\Templates;

use App\Models\MaintenanceRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

abstract class MaintenanceTemplate
{
    /**
     * Template Method:
     * Defines the common maintenance workflow.
     */
    final public function execute(
        MaintenanceRecord $maintenanceRecord,
        array $details,
        ?int $performedBy = null
    ): MaintenanceRecord {

        return DB::transaction(function () use (
            $maintenanceRecord,
            $details,
            $performedBy
        ) {

            // Step 1: Retrieve and lock the maintenance record.
            $record = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRecord->id);

            // Step 2: Validate maintenance type.
            if ($record->maintenance_type !== $this->getMaintenanceType()) {
                throw new InvalidArgumentException(
                    'Incorrect maintenance type.'
                );
            }

            // Maintenance must already have been started by the Admin.
            if ($record->status !== 'in_repair') {
                 throw new InvalidArgumentException(
                     'Maintenance must be started before it can be completed.'
         );
}

            // Step 4: Execute specific maintenance procedure.
            $finalStatus = $this->performSpecificMaintenance(
                $record,
                $details,
                $performedBy
            );

            // Step 5: Validate the returned status.
            if (!in_array($finalStatus, ['repaired', 'cannot_repair'], true)) {
                throw new InvalidArgumentException(
                    'Invalid maintenance completion status.'
                );
            }

            // Step 6: Complete maintenance.
            $record->status = $finalStatus;
            $record->completion_date = now();

            if (isset($details['remarks'])) {
                $record->remarks = $details['remarks'];
            }

            $record->save();

            return $record->fresh([
                'equipment',
                'damageReport',
                'maintenanceSchedule',
                'repairRecords'
            ]);
        });
    }

    /**
     * Each child class must identify its maintenance type.
     */
    abstract protected function getMaintenanceType(): string;

    /**
     * Each child class implements its own maintenance procedure.
     */
    abstract protected function performSpecificMaintenance(
        MaintenanceRecord $record,
        array $details,
        ?int $performedBy
    ): string;
}

<?php

namespace App\Services\Maintenance;

use App\Models\MaintenanceRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MaintenanceService
{
    /**
     * Start a maintenance process.
     */
    public function startMaintenance(
        MaintenanceRecord $maintenanceRecord
    ): MaintenanceRecord {

        return DB::transaction(function () use ($maintenanceRecord) {

            $record = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRecord->id);

            if ($record->status !== 'reported') {
                throw new InvalidArgumentException(
                    'Only reported maintenance can be started.'
                );
            }

            $record->status = 'in_repair';
            $record->start_date = now();
            $record->save();

            return $record->fresh();
        });
    }

    /**
     * Execute the appropriate maintenance workflow.
     */
    public function executeMaintenance(
        MaintenanceRecord $maintenanceRecord,
        array $details,
        ?int $performedBy = null
    ): MaintenanceRecord {

        // Select the maintenance implementation.
        $maintenance = MaintenanceFactory::create(
            $maintenanceRecord->maintenance_type
        );

        // Execute the Template Method.
        return $maintenance->execute(
            $maintenanceRecord,
            $details,
            $performedBy
        );
    }
}

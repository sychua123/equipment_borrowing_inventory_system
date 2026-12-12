<?php

namespace App\Services\Maintenance;

use App\Models\DamageReport;
use App\Models\MaintenanceRecord;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class MaintenanceService
{
    public function __construct(
        private EquipmentStatusApiClient $equipmentStatusApiClient,
        private Module2DamageFineClient $module2DamageFineClient
    ) {
    }

    /**
     * Start a maintenance process.
     */
    public function startMaintenance(
        MaintenanceRecord $maintenanceRecord
    ): MaintenanceRecord {

        // Step 1: Update the local maintenance record.
        $record = DB::transaction(function () use ($maintenanceRecord) {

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

        // Step 2: Synchronize equipment status with Module 1.
        return $this->synchronizeEquipmentStatus(
            $record,
            'under_maintenance',
            'Maintenance started through Module 3.'
        );
    }

    /**
     * Execute the appropriate maintenance workflow.
     */
    public function executeMaintenance(
        MaintenanceRecord $maintenanceRecord,
        array $details,
        ?int $performedBy = null
    ): MaintenanceRecord {

        // Step 1: Select the maintenance implementation.
        $maintenance = MaintenanceFactory::create(
            $maintenanceRecord->maintenance_type
        );

        // Step 2: Execute the Template Method.
        $record = $maintenance->execute(
            $maintenanceRecord,
            $details,
            $performedBy
        );

        // Step 3: Synchronize the repair cost with Module 2.
        $this->synchronizeDamageFine($record);

        // Step 4: Resolve the linked damage report
        // when corrective maintenance is completed successfully.
        $this->resolveDamageReport($record);

        // Step 4: Determine the corresponding equipment status.
        $equipmentStatus = match ($record->status) {
            'repaired' => 'available',
            'cannot_repair' => 'retired',
            default => throw new InvalidArgumentException(
                'Unexpected maintenance completion status.'
            ),
        };

        // Step 5: Synchronize equipment status with Module 1.
        return $this->synchronizeEquipmentStatus(
            $record,
            $equipmentStatus,
            $equipmentStatus === 'available'
                ? 'Equipment maintenance completed successfully.'
                : 'Equipment cannot be repaired and has been retired.'
        );
    }

    
    /**
     * Send completed corrective maintenance repair costs to Module 2.
     *
     * Tracks synchronization status independently from Module 1.
     */
    private function synchronizeDamageFine(
        MaintenanceRecord $maintenanceRecord
    ): void {

        if (
            $maintenanceRecord->maintenance_type !== 'corrective'
            || ! $maintenanceRecord->damage_report_id
        ) {
            return;
        }

        $maintenanceRecord->loadMissing([
            'damageReport',
            'repairRecords',
        ]);

        $damageReport = $maintenanceRecord->damageReport;

        // Manually created damage reports are not linked to borrowing.
        if (
            ! $damageReport
            || ! $damageReport->borrowing_item_id
        ) {
            return;
        }

        // Calculate the total repair cost.
        $repairCost = (float) $maintenanceRecord->repairRecords
            ->sum('repair_cost');

        $repairOutcome = match ($maintenanceRecord->status) {
            'repaired' => 'successful',
            'cannot_repair' => 'unsuccessful',
            default => throw new InvalidArgumentException(
                'Invalid corrective maintenance outcome.'
            ),
        };

        // Mark synchronization as pending.
        $record = DB::transaction(function () use ($maintenanceRecord) {
            $record = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRecord->id);

            $record->damage_fine_sync_status = 'pending';
            $record->damage_fine_sync_error = null;
            $record->damage_fine_synced_at = null;
            $record->save();

            return $record;
        });

        try {
            // Send repair information to Module 2.
            $this->module2DamageFineClient->notifyRepairCompleted(
                (int) $damageReport->borrowing_item_id,
                (int) $damageReport->id,
                $repairCost,
                $repairOutcome
            );

            // Mark synchronization as successful.
            $record->damage_fine_sync_status = 'synchronized';
            $record->damage_fine_sync_error = null;
            $record->damage_fine_synced_at = now();
            $record->save();

        } catch (Throwable $exception) {

            // Record the failure without interrupting Module 1 synchronization.
            $record->damage_fine_sync_status = 'failed';
            $record->damage_fine_sync_error = substr(
                $exception->getMessage(),
                0,
                5000
            );
            $record->damage_fine_synced_at = null;
            $record->save();

            // Do not throw here.
            // Module 1 equipment synchronization must still continue.
        }
    }

    /**
     * Resolve the linked damage report after successful corrective maintenance.
     */
    private function resolveDamageReport(
        MaintenanceRecord $maintenanceRecord
    ): void {

        // Only successful corrective maintenance resolves a damage report.
        if (
            $maintenanceRecord->maintenance_type !== 'corrective' ||
            $maintenanceRecord->status !== 'repaired' ||
            ! $maintenanceRecord->damage_report_id
        ) {
            return;
        }

        DB::transaction(function () use ($maintenanceRecord) {

            $damageReport = DamageReport::query()
                ->lockForUpdate()
                ->find($maintenanceRecord->damage_report_id);

            if (! $damageReport) {
                return;
            }

            // Do not change reports that are already resolved or closed.
            if (in_array($damageReport->status, [
                'reported',
                'under_assessment',
                'assessed',
            ], true)) {
                $damageReport->status = 'resolved';
                $damageReport->save();
            }
        });
    }

    /**
     * Synchronize the equipment status with Module 1.
     *
     * The local maintenance record is saved before calling the API.
     * If the API fails, the failure is recorded for later retry.
     */
    private function synchronizeEquipmentStatus(
        MaintenanceRecord $maintenanceRecord,
        string $equipmentStatus,
        string $remarks
    ): MaintenanceRecord {

        // Mark synchronization as pending before the API request.
        $record = DB::transaction(function () use ($maintenanceRecord) {

            $record = MaintenanceRecord::query()
                ->lockForUpdate()
                ->findOrFail($maintenanceRecord->id);

            $record->equipment_sync_status = 'pending';
            $record->equipment_sync_error = null;
            $record->equipment_synced_at = null;
            $record->save();

            return $record->fresh();
        });

        try {

            // Send the equipment status update to Module 1.
            $this->equipmentStatusApiClient->updateStatus(
                $record->equipment_id,
                $equipmentStatus,
                $remarks
            );

            // Mark synchronization as successful.
            $record->equipment_sync_status = 'synchronized';
            $record->equipment_sync_error = null;
            $record->equipment_synced_at = now();
            $record->save();

            return $record->fresh();

        } catch (Throwable $exception) {

            // Save the failure so Admin can retry later.
            $record->equipment_sync_status = 'failed';
            $record->equipment_sync_error = substr(
                $exception->getMessage(),
                0,
                5000
            );
            $record->equipment_synced_at = null;
            $record->save();

            throw new RuntimeException(
                'The maintenance record was saved, but the equipment status '
                . 'could not be synchronized with Module 1. '
                . 'Please retry the synchronization. '
                . 'Reason: ' . $exception->getMessage(),
                0,
                $exception
            );
        }
    }


    /**
     * Retry damage fine synchronization with Module 2.
     *
     * This does not execute corrective maintenance again.
     */
    public function retryDamageFineSync(
        MaintenanceRecord $maintenanceRecord
    ): MaintenanceRecord {

        $record = $maintenanceRecord->fresh();

        if (! $record) {
            throw new InvalidArgumentException(
                'Maintenance record could not be found.'
            );
        }

        // Only completed corrective maintenance can synchronize a damage fine.
        if (
            $record->maintenance_type !== 'corrective'
            || ! in_array($record->status, [
                'repaired',
                'cannot_repair',
            ], true)
        ) {
            throw new InvalidArgumentException(
                'Only completed corrective maintenance can synchronize a damage fine.'
            );
        }

        // Retrieve the latest damage report and repair records.
        $record->load([
            'damageReport',
            'repairRecords',
        ]);

        if (
            ! $record->damageReport
            || ! $record->damageReport->borrowing_item_id
        ) {
            throw new InvalidArgumentException(
                'This maintenance record is not linked to a borrowing request.'
            );
        }

        // Retry the existing synchronization workflow.
        $this->synchronizeDamageFine($record);

        $record->refresh();

        // Report the failure to the Admin if the retry fails again.
        if ($record->damage_fine_sync_status === 'failed') {
            throw new RuntimeException(
                'Damage fine synchronization failed. '
                . ($record->damage_fine_sync_error
                    ?? 'Please try again later.')
            );
        }

        return $record;
    }

    /**
     * Retry synchronization for an existing maintenance record.
     *
     * This does not start or execute maintenance again.
     */
    public function retryEquipmentStatusSync(
        MaintenanceRecord $maintenanceRecord
    ): MaintenanceRecord {

        $record = $maintenanceRecord->fresh();

        if (! $record) {
            throw new InvalidArgumentException(
                'Maintenance record could not be found.'
            );
        }

        // Determine the correct equipment status from the
        // current maintenance record status.
        $equipmentStatus = match ($record->status) {
            'in_repair' => 'under_maintenance',
            'repaired' => 'available',
            'cannot_repair' => 'retired',
            default => throw new InvalidArgumentException(
                'This maintenance record does not require equipment status synchronization.'
            ),
        };

        $remarks = match ($record->status) {
            'in_repair' => 'Equipment status synchronization retried: maintenance is in progress.',
            'repaired' => 'Equipment status synchronization retried: maintenance completed successfully.',
            'cannot_repair' => 'Equipment status synchronization retried: equipment cannot be repaired and has been retired.',
        };

        return $this->synchronizeEquipmentStatus(
            $record,
            $equipmentStatus,
            $remarks
        );
    }
}

<?php

namespace App\Services\Inventory;

use App\Models\Equipment;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class EquipmentStatusService
{
    /**
     * Mark equipment as borrowed when Admin issues it.
     */
    public function markAsBorrowed(
        int $equipmentId,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        return $this->changeEquipmentStatus(
            $equipmentId,
            'available',
            'borrowed',
            $changedBy,
            $remarks,
            'Equipment cannot be issued because it is not currently available.'
        );
    }

    /**
     * Update equipment status after Admin receives and inspects it.
     */
    public function markAsReturned(
        int $equipmentId,
        string $returnCondition,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        if (!in_array($returnCondition, [
            'good',
            'minor_damage',
            'major_damage',
        ], true)) {
            throw new DomainException('Invalid return condition.');
        }

        return DB::transaction(function () use (
            $equipmentId,
            $returnCondition,
            $changedBy,
            $remarks
        ) {
            $equipment = Equipment::query()
                ->whereKey($equipmentId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($equipment->status !== 'borrowed') {
                throw new DomainException(
                    'Equipment cannot be returned because it is not currently borrowed.'
                );
            }

            // Update equipment status to available.
            $equipment->status = 'available';

            // Preserve the actual condition recorded during return.
            $equipment->equipment_condition = $returnCondition;

            $equipment->save();

            return $equipment;
        }, 3);
    }

    /**
     * Mark borrowed equipment as lost.
     */
    public function markAsLost(
        int $equipmentId,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        return $this->changeEquipmentStatus(
            $equipmentId,
            'borrowed',
            'lost',
            $changedBy,
            $remarks,
            'Only borrowed equipment can be marked as lost.'
        );
    }

    /**
     * Mark equipment as under maintenance.
     * Used by Module 3.
     */
    public function markAsUnderMaintenance(
        int $equipmentId,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        return $this->changeEquipmentStatus(
            $equipmentId,
            'available',
            'under_maintenance',
            $changedBy,
            $remarks,
            'Only available equipment can be moved into maintenance.'
        );
    }

    /**
     * Mark equipment as available after successful maintenance.
     * Used by Module 3.
     */
    public function markAsAvailable(
        int $equipmentId,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        return $this->changeEquipmentStatus(
            $equipmentId,
            'under_maintenance',
            'available',
            $changedBy,
            $remarks,
            'Only equipment under maintenance can be marked as available.'
        );
    }

    /**
     * Retire equipment when it cannot be repaired.
     * Used by Module 3.
     */
    public function markAsRetired(
        int $equipmentId,
        ?int $changedBy = null,
        ?string $remarks = null
    ): Equipment {
        return $this->changeEquipmentStatus(
            $equipmentId,
            'under_maintenance',
            'retired',
            $changedBy,
            $remarks,
            'Only equipment under maintenance can be retired.'
        );
    }

    /**
     * Shared status update method.
     *
     * All status changes go through Equipment::changeStatus()
     * so the Observer pattern can record and react to changes.
     */
    private function changeEquipmentStatus(
        int $equipmentId,
        string $expectedStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $remarks,
        string $errorMessage
    ): Equipment {
        return DB::transaction(function () use (
            $equipmentId,
            $expectedStatus,
            $newStatus,
            $changedBy,
            $remarks,
            $errorMessage
        ) {
            $equipment = Equipment::query()
                ->lockForUpdate()
                ->find($equipmentId);

            if (! $equipment) {
                throw (new ModelNotFoundException())
                    ->setModel(Equipment::class, [$equipmentId]);
            }

            if ($equipment->status !== $expectedStatus) {
                throw new DomainException($errorMessage);
            }

            $equipment->changeStatus(
                $newStatus,
                $changedBy,
                $remarks
            );

            return $equipment->fresh();
        });
    }
}

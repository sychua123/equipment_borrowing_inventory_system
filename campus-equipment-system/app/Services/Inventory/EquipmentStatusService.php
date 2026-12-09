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
    public function markAsBorrowed(int $equipmentId): Equipment
    {
        return DB::transaction(function () use ($equipmentId) {

            $equipment = Equipment::query()
                ->lockForUpdate()
                ->find($equipmentId);

            if (! $equipment) {
                throw (new ModelNotFoundException())
                    ->setModel(Equipment::class, [$equipmentId]);
            }

            if ($equipment->status !== 'available') {
                throw new DomainException(
                    'Equipment cannot be issued because it is not currently available.'
                );
            }

            $equipment->status = 'borrowed';
            $equipment->saveOrFail();

            return $equipment->fresh();
        });
    }

    /**
     * Update equipment status after Admin receives and inspects it.
     */
    public function markAsReturned(
        int $equipmentId,
        string $returnCondition
    ): Equipment {
        return DB::transaction(function () use (
            $equipmentId,
            $returnCondition
        ) {

            $equipment = Equipment::query()
                ->lockForUpdate()
                ->find($equipmentId);

            if (! $equipment) {
                throw (new ModelNotFoundException())
                    ->setModel(Equipment::class, [$equipmentId]);
            }

            if ($equipment->status !== 'borrowed') {
                throw new DomainException(
                    'Equipment cannot be returned because it is not currently borrowed.'
                );
            }

            $newStatus = match ($returnCondition) {
                'good' => 'available',
                'minor_damage', 'major_damage' => 'under_maintenance',
                default => throw new DomainException(
                    'Invalid return condition.'
                ),
            };

            $equipment->status = $newStatus;
            $equipment->saveOrFail();

            return $equipment->fresh();
        });
    }

    /**
     * Mark borrowed equipment as lost.
     * Lost equipment is handled separately from physical returns.
     */
    public function markAsLost(int $equipmentId): Equipment
    {
        return DB::transaction(function () use ($equipmentId) {

            $equipment = Equipment::query()
                ->lockForUpdate()
                ->find($equipmentId);

            if (! $equipment) {
                throw (new ModelNotFoundException())
                    ->setModel(Equipment::class, [$equipmentId]);
            }

            if ($equipment->status !== 'borrowed') {
                throw new DomainException(
                    'Only borrowed equipment can be marked as lost.'
                );
            }

            $equipment->status = 'lost';
            $equipment->saveOrFail();

            return $equipment->fresh();
        });
    }
}

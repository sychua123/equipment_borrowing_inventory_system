<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\FineManagementService;
use App\Services\Inventory\EquipmentStatusService;
use App\Services\NotificationService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class EquipmentReturnService
{
    public function __construct(
        private EquipmentStatusService $equipmentStatusService,
        private FineManagementService $fineManagementService,
        private Module3DamageReportClient $damageReportClient,
        private NotificationService $notificationService
    ) {
    }

    /**
     * Receive and process one returned equipment item.
     */
    public function returnItem(
        int $borrowingItemId,
        User $admin,
        string $returnCondition,
        ?string $damageDescription = null,
        ?string $evidenceUrl = null
    ): BorrowingItem {

        // Only Admin users can process equipment returns.
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'authorization' => 'Only an Admin can process equipment returns.',
            ]);
        }

        // Lost equipment is handled through a separate workflow.
        if (! in_array(
            $returnCondition,
            ['good', 'minor_damage', 'major_damage'],
            true
        )) {
            throw ValidationException::withMessages([
                'return_condition' => 'Invalid equipment return condition.',
            ]);
        }

        // Damage description is compulsory for damaged equipment.
        if (
            in_array($returnCondition, ['minor_damage', 'major_damage'], true)
            && blank($damageDescription)
        ) {
            throw ValidationException::withMessages([
                'damage_description' => 'A damage description is required.',
            ]);
        }

        // Complete Module 2 return processing first.
        $returnedItem = DB::transaction(function () use (
            $borrowingItemId,
            $admin,
            $returnCondition,
            $damageDescription,
            $evidenceUrl
        ) {

            // Lock the borrowing item to prevent duplicate returns.
            $item = BorrowingItem::query()
                ->lockForUpdate()
                ->findOrFail($borrowingItemId);

            // Lock the parent request to prevent concurrent
            // return operations from updating its status incorrectly.
            $borrowingRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($item->borrowing_request_id);

            // Only issued or overdue equipment can be returned.
            if (! in_array($item->status, ['issued', 'overdue'], true)) {
                throw ValidationException::withMessages([
                    'return' => 'Only issued or overdue equipment can be returned.',
                ]);
            }

            if ($item->actual_return_date !== null) {
                throw ValidationException::withMessages([
                    'return' => 'This equipment has already been returned.',
                ]);
            }

            // Calculate overdue fine BEFORE recording the return date.
            $this->fineManagementService->updateOverdueFine($item);

            // Update Module 1 equipment status.
            try {
                $this->equipmentStatusService->markAsReturned(
                    (int) $item->equipment_id,
                    $returnCondition
                );
            } catch (DomainException $exception) {
                throw ValidationException::withMessages([
                    'return' => $exception->getMessage(),
                ]);
            }

            // Record the return information in Module 2.
            $oldStatus = $item->status;

            $item->return_condition = $returnCondition;
            $item->actual_return_date = now();
            $item->received_by = $admin->id;
            $item->status = 'returned';

            // Set damage report synchronization status.
            if (in_array($returnCondition, ['minor_damage', 'major_damage'], true)) {
                $item->damage_report_sync_status = 'pending';
                $item->damage_report_synced_at = null;
                $item->damage_report_sync_error = null;
                $item->damage_report_description = $damageDescription;
                $item->damage_report_evidence_url = $evidenceUrl;
            } else {
                $item->damage_report_sync_status = 'not_required';
                $item->damage_report_synced_at = null;
                $item->damage_report_sync_error = null;
                $item->damage_report_description = null;
                $item->damage_report_evidence_url = null;
            }

            $item->saveOrFail();

            // Notify the borrower.
            $this->notificationService->borrowingItemStatusChanged(
                $item,
                $oldStatus,
                $item->status
            );

            // Check whether any equipment items are still awaiting
            // issuance or return.
            $hasOutstandingItems = BorrowingItem::query()
                ->where('borrowing_request_id', $borrowingRequest->id)
                ->whereIn('status', ['approved', 'issued', 'overdue'])
                ->exists();

            // Check whether at least one item has been returned.
            $hasReturnedItems = BorrowingItem::query()
                ->where('borrowing_request_id', $borrowingRequest->id)
                ->where('status', 'returned')
                ->exists();

            // Update the overall borrowing request status.
            if ($hasReturnedItems && $hasOutstandingItems) {
                $borrowingRequest->status = 'partially_returned';
                $borrowingRequest->saveOrFail();
            } elseif ($hasReturnedItems && ! $hasOutstandingItems) {
                $borrowingRequest->status = 'returned';
                $borrowingRequest->saveOrFail();
            }

            return $item->fresh([
                'equipment',
                'borrowingRequest',
                'receivedBy',
                'fines',
            ]);
        });

        // Module 3 synchronization happens AFTER the Module 2
        // transaction has successfully committed.
        if (
            in_array($returnCondition, ['minor_damage', 'major_damage'], true)
            && $returnedItem->damage_report_sync_status === 'pending'
        ) {
            try {
                $this->damageReportClient->createDamageReport(
                    (int) $returnedItem->equipment_id,
                    (int) $returnedItem->id,
                    (int) $admin->id,
                    $returnCondition,
                    $damageDescription,
                    $evidenceUrl
                );

                // Record successful synchronization.
                $returnedItem->damage_report_sync_status = 'synced';
                $returnedItem->damage_report_synced_at = now();
                $returnedItem->damage_report_sync_error = null;
                $returnedItem->saveOrFail();

            } catch (Throwable $exception) {
                // The equipment return remains successful.
                // The damage report can be retried later.
                $returnedItem->damage_report_sync_status = 'failed';
                $returnedItem->damage_report_sync_error = $exception->getMessage();
                $returnedItem->saveOrFail();

                Log::error('Module 3 damage report synchronization failed.', [
                    'borrowing_item_id' => $returnedItem->id,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }

        return $returnedItem->fresh([
            'equipment',
            'borrowingRequest',
            'receivedBy',
            'fines',
        ]);
    }
}

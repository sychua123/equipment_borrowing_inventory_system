<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\FineManagementService;
use App\Services\Inventory\EquipmentStatusService;
use App\Services\NotificationService;
use App\Services\Borrowing\Module3DamageReportClient;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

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

        // Send a damage report to Module 3 before starting the
        // local return transaction. This avoids holding database
        // locks while waiting for the external HTTP request.
        if (in_array($returnCondition, ['minor_damage', 'major_damage'], true)) {

            if (blank($damageDescription)) {
                throw ValidationException::withMessages([
                    'damage_description' => 'A damage description is required.',
                ]);
            }

            $itemForReport = BorrowingItem::query()
                ->with('equipment')
                ->findOrFail($borrowingItemId);

            if (
                ! in_array($itemForReport->status, ['issued', 'overdue'], true)
                || $itemForReport->actual_return_date !== null
            ) {
                throw ValidationException::withMessages([
                    'return' => 'This equipment cannot be returned in its current status.',
                ]);
            }

            $this->damageReportClient->createDamageReport(
                (int) $itemForReport->equipment_id,
                (int) $itemForReport->id,
                (int) $admin->id,
                $returnCondition,
                $damageDescription,
                $evidenceUrl
            );
        }

        return DB::transaction(function () use (
            $borrowingItemId,
            $admin,
            $returnCondition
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
            // This ensures the overdue strategy can calculate correctly.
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
    }
}

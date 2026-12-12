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
use Illuminate\Validation\ValidationException;

class LostEquipmentService
{
    public function __construct(
        private EquipmentStatusService $equipmentStatusService,
        private FineManagementService $fineManagementService,
        private NotificationService $notificationService
    ) {
    }

    /**
     * Mark borrowed equipment as lost and create its replacement fine.
     */
    public function markAsLost(
        int $borrowingItemId,
        User $admin,
        float $replacementCost
    ): BorrowingItem {

        // Only Admin users can process lost equipment.
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'authorization' => 'Only an Admin can mark equipment as lost.',
            ]);
        }

        return DB::transaction(function () use (
            $borrowingItemId,
            $admin,
            $replacementCost
        ) {

            // Lock the borrowing item to prevent concurrent processing.
            $item = BorrowingItem::query()
                ->lockForUpdate()
                ->findOrFail($borrowingItemId);

            // Lock the parent borrowing request.
            $borrowingRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($item->borrowing_request_id);

            // Only issued or overdue equipment can be marked as lost.
            if (! in_array($item->status, ['issued', 'overdue'], true)) {
                throw ValidationException::withMessages([
                    'lost' => 'Only issued or overdue equipment can be marked as lost.',
                ]);
            }

            if ($item->actual_return_date !== null) {
                throw ValidationException::withMessages([
                    'lost' => 'This equipment has already been returned.',
                ]);
            }

            $item->loadMissing('equipment');

            $purchaseCost = (float) $item->equipment->purchase_cost;

            // Validate the Admin-assessed replacement cost.
            if ($replacementCost <= 0) {
                throw ValidationException::withMessages([
                    'replacement_cost' => 'Replacement cost must be greater than RM0.',
                ]);
            }

            if ($replacementCost > $purchaseCost) {
                throw ValidationException::withMessages([
                    'replacement_cost' => 'Replacement cost cannot exceed the original purchase cost of RM'
                        . number_format($purchaseCost, 2) . '.',
                ]);
            }

            // Update Module 1 equipment status.
            try {
                $this->equipmentStatusService->markAsLost(
                    (int) $item->equipment_id
                );
            } catch (DomainException $exception) {
                throw ValidationException::withMessages([
                    'lost' => $exception->getMessage(),
                ]);
            }

            // Create the lost equipment replacement fine.
            $this->fineManagementService->updateLostFine(
                $item,
                $replacementCost
            );

            // Record the lost equipment information in Module 2.
            $oldStatus = $item->status;

            $item->return_condition = 'lost';
            $item->status = 'lost';
            $item->remarks = trim(
                ($item->remarks ? $item->remarks . "\n" : '')
                . 'Marked as lost by Admin on '
                . now()->format('Y-m-d H:i:s')
                . '. Replacement cost: RM'
                . number_format($replacementCost, 2)
            );

            $item->saveOrFail();

            // Notify the borrower.
            $this->notificationService->borrowingItemStatusChanged(
                $item,
                $oldStatus,
                $item->status
            );

            // Check the statuses of all items in this borrowing request.
            $items = BorrowingItem::query()
                ->where('borrowing_request_id', $borrowingRequest->id)
                ->get(['status']);

            $hasOutstandingItems = $items->contains(
                fn ($borrowingItem) => in_array(
                    $borrowingItem->status,
                    ['pending', 'approved', 'issued', 'overdue'],
                    true
                )
            );

            $hasReturnedItems = $items->contains(
                fn ($borrowingItem) => $borrowingItem->status === 'returned'
            );

            $hasLostItems = $items->contains(
                fn ($borrowingItem) => $borrowingItem->status === 'lost'
            );

            // Determine the overall borrowing request status.
            if (! $hasOutstandingItems) {
                if ($hasLostItems) {
                    // All items have been resolved, but at least one was lost.
                    $borrowingRequest->status = 'lost';
                } elseif ($hasReturnedItems) {
                    // All items have been physically returned.
                    $borrowingRequest->status = 'returned';
                }
            } elseif ($hasReturnedItems) {
                // Some items have been returned while others remain outstanding.
                $borrowingRequest->status = 'partially_returned';
            }

            $borrowingRequest->saveOrFail();

            return $item->fresh([
                'equipment',
                'borrowingRequest',
                'fines',
            ]);
        });
    }
}

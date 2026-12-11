<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\Inventory\EquipmentStatusService;
use App\Services\NotificationService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EquipmentIssuanceService
{
    public function __construct(
        private EquipmentStatusService $equipmentStatusService,
        private NotificationService $notificationService
    ) {
    }

    /**
     * Issue one approved equipment item to a borrower.
     */
    public function issue(int $borrowingItemId, User $admin): BorrowingItem
    {
        // Only Admin users can issue equipment.
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'authorization' => 'Only an Admin can issue equipment.',
            ]);
        }

        return DB::transaction(function () use (
            $borrowingItemId,
            $admin
        ) {

            // Lock the borrowing item to prevent duplicate issuance.
            $item = BorrowingItem::query()
                ->lockForUpdate()
                ->findOrFail($borrowingItemId);

            // Lock the parent borrowing request.
            // This prevents concurrent issuance of different items
            // under the same borrowing request.
            $borrowingRequest = BorrowingRequest::query()
                ->lockForUpdate()
                ->findOrFail($item->borrowing_request_id);

            // Only approved items can be issued.
            if ($item->status !== 'approved') {
                throw ValidationException::withMessages([
                    'issuance' => 'Only approved equipment items can be issued.',
                ]);
            }

            // Verify the parent borrowing request.
            if (! in_array(
                $borrowingRequest->status,
                ['approved', 'partially_approved'],
                true
            )) {
                throw ValidationException::withMessages([
                    'issuance' => 'This borrowing request is not ready for issuance.',
                ]);
            }

            // Call Module 1 business logic directly.
            // No HTTP request or second Laravel server is required.
            try {
                $this->equipmentStatusService->markAsBorrowed(
                    (int) $item->equipment_id
                );
            } catch (DomainException $exception) {
                throw ValidationException::withMessages([
                    'issuance' => $exception->getMessage(),
                ]);
            }

            // Record the issuance in Module 2.
            $oldStatus = $item->status;

            $item->status = 'issued';
            $item->issued_by = $admin->id;
            $item->borrow_date = now();
            $item->saveOrFail();

            // Notify the borrower.
            $this->notificationService->borrowingItemStatusChanged(
                $item,
                $oldStatus,
                $item->status
            );

            // Check whether any approved items are still waiting
            // to be issued for this borrowing request.
            $remainingApprovedItems = BorrowingItem::query()
                ->where('borrowing_request_id', $borrowingRequest->id)
                ->where('status', 'approved')
                ->exists();

            // Update the parent request only after all approved
            // equipment items have been issued.
            if (! $remainingApprovedItems) {

                $hasIssuedItems = BorrowingItem::query()
                    ->where('borrowing_request_id', $borrowingRequest->id)
                    ->where('status', 'issued')
                    ->exists();

                if ($hasIssuedItems) {
                    $borrowingRequest->status = 'issued';
                    $borrowingRequest->saveOrFail();
                }
            }

            return $item->fresh([
                'equipment',
                'borrowingRequest',
                'issuedBy',
            ]);
        });
    }
}

<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class EquipmentIssuanceService
{
    public function __construct(
        private Module1EquipmentStatusClient $module1Client
    ) {
    }

    /**
     * Issue one approved equipment item to a borrower.
     */
    public function issue(int $borrowingItemId, User $admin): BorrowingItem
    {
        if (! $admin->isAdmin()) {
            throw ValidationException::withMessages([
                'authorization' => 'Only an Admin can issue equipment.',
            ]);
        }

        // Tracks whether Module 1 has already confirmed its update.
        // This helps identify cases that require manual reconciliation.
        $module1Updated = false;

        try {
            return DB::transaction(function () use (
                $borrowingItemId,
                $admin,
                &$module1Updated
            ) {
                // Lock the borrowing item to prevent duplicate issuance
                // from simultaneous Admin requests.
                $item = BorrowingItem::query()
                    ->with('borrowingRequest')
                    ->lockForUpdate()
                    ->findOrFail($borrowingItemId);

                // Only approved items can be issued.
                if ($item->status !== 'approved') {
                    throw ValidationException::withMessages([
                        'issuance' => 'Only approved equipment items can be issued.',
                    ]);
                }

                $borrowingRequest = $item->borrowingRequest;

                if (
                    ! $borrowingRequest
                    || ! in_array(
                        $borrowingRequest->status,
                        ['approved', 'partially_approved'],
                        true
                    )
                ) {
                    throw ValidationException::withMessages([
                        'issuance' => 'This borrowing request is not ready for issuance.',
                    ]);
                }

                // Ask Module 1 to update the equipment status first.
                $this->module1Client->markAsBorrowed(
                    (int) $item->equipment_id
                );

                $module1Updated = true;

                // Record the issuance in Module 2 only after
                // Module 1 confirms the equipment status update.
                $item->status = 'issued';
                $item->issued_by = $admin->id;
                $item->borrow_date = now();
                $item->saveOrFail();

                // Mark the overall request as issued only when
                // every approved item has been issued.
                $remainingApprovedItems = BorrowingItem::query()
                    ->where('borrowing_request_id', $borrowingRequest->id)
                    ->where('status', 'approved')
                    ->exists();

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
        } catch (Throwable $exception) {
            // Module 1 and Module 2 use separate operations.
            // If Module 1 succeeded but Module 2 failed, their
            // records may need manual reconciliation.
            if ($module1Updated) {
                Log::critical(
                    'Equipment issuance requires reconciliation.',
                    [
                        'borrowingItemID' => $borrowingItemId,
                        'adminID' => $admin->id,
                        'exception' => $exception->getMessage(),
                    ]
                );

                throw new RuntimeException(
                    'Module 1 updated the equipment, but Module 2 could not '
                    . 'complete the issuance record. Please contact the system '
                    . 'administrator to reconcile the equipment status.',
                    0,
                    $exception
                );
            }

            throw $exception;
        }
    }
}

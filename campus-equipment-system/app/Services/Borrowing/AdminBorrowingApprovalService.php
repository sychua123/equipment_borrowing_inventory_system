<?php

namespace App\Services\Borrowing;

use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminBorrowingApprovalService
{
    public function __construct(
        private NotificationService $notificationService
    ) {
    }

    /**
     * Review all equipment items in a borrowing request.
     *
     * Each decision contains:
     * - item_id
     * - decision: approved or rejected
     * - rejection_reason (required when rejected)
     */
    public function review(
        int $borrowingRequestId,
        User $admin,
        array $decisions
    ): BorrowingRequest {

        return DB::transaction(function () use (
            $borrowingRequestId,
            $admin,
            $decisions
        ) {

            // Lock the borrowing request.
            $borrowing = BorrowingRequest::query()
                ->whereKey($borrowingRequestId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($borrowing->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Only pending borrowing requests can be reviewed.',
                ]);
            }

            // Lock all equipment items belonging to this request.
            $items = $borrowing->borrowingItems()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'equipment' => 'This request contains no equipment items.',
                ]);
            }

            // All items must still be pending.
            foreach ($items as $item) {
                if ($item->status !== 'pending') {
                    throw ValidationException::withMessages([
                        'equipment' => 'One or more equipment items have already been processed.',
                    ]);
                }
            }

            // Build a map of submitted decisions by item ID.
            $decisionMap = [];

            foreach ($decisions as $decision) {

                $itemId = (int) ($decision['item_id'] ?? 0);

                if ($itemId <= 0 || isset($decisionMap[$itemId])) {
                    throw ValidationException::withMessages([
                        'decisions' => 'Invalid or duplicate equipment item decision.',
                    ]);
                }

                $decisionMap[$itemId] = $decision;
            }

            // Ensure every item is included exactly once.
            $requestItemIds = $items->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->sort()
                ->values()
                ->all();

            $submittedItemIds = array_keys($decisionMap);

            sort($submittedItemIds);

            if ($requestItemIds !== $submittedItemIds) {
                throw ValidationException::withMessages([
                    'decisions' => 'Please submit a decision for every equipment item in this request.',
                ]);
            }

            $approvedCount = 0;
            $rejectedCount = 0;

            // Process each equipment item.
            foreach ($items as $item) {

                $decision = $decisionMap[$item->id];
                $action = $decision['decision'] ?? null;

                if (!in_array($action, ['approved', 'rejected'], true)) {
                    throw ValidationException::withMessages([
                        'decisions' => 'Each equipment item must be approved or rejected.',
                    ]);
                }

                if ($action === 'rejected') {

                    $reason = trim($decision['rejection_reason'] ?? '');

                    if ($reason === '' || mb_strlen($reason) > 1000) {
                        throw ValidationException::withMessages([
                            'decisions' => 'Every rejected item must have a valid rejection reason.',
                        ]);
                    }

                    $oldStatus = $item->status;

                    $item->update([
                        'status' => 'rejected',
                        'rejection_reason' => $reason,
                    ]);

                    $this->notificationService->borrowingItemStatusChanged(
                        $item,
                        $oldStatus,
                        $item->status
                    );

                    $rejectedCount++;

                } else {

                    $oldStatus = $item->status;

                    $item->update([
                        'status' => 'approved',
                        'rejection_reason' => null,
                    ]);

                    $this->notificationService->borrowingItemStatusChanged(
                        $item,
                        $oldStatus,
                        $item->status
                    );

                    $approvedCount++;
                }
            }

            // Calculate the overall borrowing request status.
            if ($approvedCount === $items->count()) {
                $requestStatus = 'approved';
            } elseif ($rejectedCount === $items->count()) {
                $requestStatus = 'rejected';
            } else {
                $requestStatus = 'partially_approved';
            }

            // Update the borrowing request.
            $borrowing->update([
                'status' => $requestStatus,
                'approved_by' => $approvedCount > 0 ? $admin->id : null,
                'approved_at' => $approvedCount > 0 ? now() : null,
                'rejection_reason' => null,
            ]);

            return $borrowing->fresh([
                'user',
                'borrowingItems.equipment',
            ]);
        });
    }
}

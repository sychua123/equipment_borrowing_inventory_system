<?php

namespace App\Console\Commands;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use Illuminate\Console\Command;
use App\Services\NotificationService;
use App\Services\FineManagementService;
use Illuminate\Support\Facades\DB;

class MarkOverdueBorrowingItems extends Command
{
    protected $signature = 'app:mark-overdue-borrowing-items';

    protected $description = 'Automatically cancel expired unissued items and mark issued borrowing items as overdue';

    public function handle(
        NotificationService $notificationService,
        FineManagementService $fineManagementService
    ): int {

        $updatedCount = 0;
        $cancelledCount = 0;

        BorrowingItem::query()
            ->whereIn('status', [
                'pending',
                'approved',
                'issued',
                'overdue',
            ])
            ->whereNull('actual_return_date')
            ->whereDate('expected_return_date', '<', today())
            ->orderBy('id')
            ->chunkById(100, function ($items) use (
                &$updatedCount,
                &$cancelledCount,
                $notificationService,
                $fineManagementService
            ) {

                foreach ($items as $item) {

                    DB::transaction(function () use (
                        $item,
                        &$updatedCount,
                        &$cancelledCount,
                        $notificationService,
                        $fineManagementService
                    ) {

                        $lockedItem = BorrowingItem::whereKey($item->id)
                            ->lockForUpdate()
                            ->first();

                        // Recheck conditions after acquiring the lock.
                        if (
                            ! $lockedItem ||
                            ! in_array($lockedItem->status, [
                                'pending',
                                'approved',
                                'issued',
                                'overdue',
                            ], true) ||
                            $lockedItem->actual_return_date !== null ||
                            ! $lockedItem->expected_return_date ||
                            $lockedItem->expected_return_date->toDateString()
                                >= today()->toDateString()
                        ) {
                            return;
                        }

                        $oldStatus = $lockedItem->status;

                        /*
                         * CASE 1:
                         * Approved but not issued.
                         * Automatically cancel the expired item.
                         */
                        if (in_array($oldStatus, ['pending', 'approved'], true)) {

                            $lockedItem->status = 'cancelled';
                            $lockedItem->saveOrFail();

                            $notificationService->borrowingItemStatusChanged(
                                $lockedItem,
                                $oldStatus,
                                'cancelled'
                            );

                            $cancelledCount++;

                            // Update the parent request only when
                            // every item in the request is cancelled.
                            $borrowingRequest = BorrowingRequest::query()
                                ->lockForUpdate()
                                ->find($lockedItem->borrowing_request_id);

                            if ($borrowingRequest) {

                                $hasNonCancelledItems = BorrowingItem::query()
                                    ->where(
                                        'borrowing_request_id',
                                        $borrowingRequest->id
                                    )
                                    ->where('status', '!=', 'cancelled')
                                    ->exists();

                                if (! $hasNonCancelledItems) {
                                    $borrowingRequest->status = 'cancelled';
                                    $borrowingRequest->saveOrFail();
                                }
                            }

                            return;
                        }

                        /*
                         * CASE 2:
                         * Issued equipment has passed its expected
                         * return date. Mark it as overdue.
                         */
                        if ($oldStatus === 'issued') {

                            $lockedItem->status = 'overdue';
                            $lockedItem->saveOrFail();

                            $notificationService->borrowingItemStatusChanged(
                                $lockedItem,
                                $oldStatus,
                                'overdue'
                            );

                            $updatedCount++;
                        }

                        /*
                         * CASE 3:
                         * Calculate or update overdue fines.
                         * This also handles items already overdue.
                         */
                        $fineManagementService->updateOverdueFine(
                            $lockedItem
                        );
                    });
                }
            });

        $this->info(
            "Borrowing tracking completed. "
            . "{$cancelledCount} item(s) cancelled. "
            . "{$updatedCount} item(s) newly marked as overdue."
        );

        return self::SUCCESS;
    }
}

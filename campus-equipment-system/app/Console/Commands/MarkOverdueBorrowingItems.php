<?php

namespace App\Console\Commands;

use App\Models\BorrowingItem;
use Illuminate\Console\Command;
use App\Services\NotificationService;
use App\Services\FineManagementService;
use Illuminate\Support\Facades\DB;

class MarkOverdueBorrowingItems extends Command
{
    protected $signature = 'app:mark-overdue-borrowing-items';

    protected $description = 'Automatically mark issued borrowing items as overdue when their expected return date has passed';

    public function handle(
        NotificationService $notificationService,
        FineManagementService $fineManagementService
    ): int
    {
        $updatedCount = 0;

        BorrowingItem::query()
            ->whereIn('status', ['issued', 'overdue'])
            ->whereNull('actual_return_date')
            ->whereDate('expected_return_date', '<', today())
            ->orderBy('id')
            ->chunkById(100, function ($items) use (
                &$updatedCount,
                $notificationService,
                $fineManagementService
            ) {
                foreach ($items as $item) {
                    DB::transaction(function () use (
                        $item,
                        &$updatedCount,
                        $notificationService,
                        $fineManagementService
                    ) {
                        $lockedItem = BorrowingItem::whereKey($item->id)
                            ->lockForUpdate()
                            ->first();

                        // Recheck the conditions after acquiring the lock.
                        if (
                            !$lockedItem ||
                            !in_array($lockedItem->status, ['issued', 'overdue']) ||
                            $lockedItem->actual_return_date !== null ||
                            !$lockedItem->expected_return_date ||
                            $lockedItem->expected_return_date->toDateString() >= today()->toDateString()
                        ) {
                            return;
                        }

                        $oldStatus = $lockedItem->status;

                        // Only change status and send status notification
                        // when the item is newly overdue.
                        if ($oldStatus === 'issued') {
                            $lockedItem->status = 'overdue';
                            $lockedItem->saveOrFail();

                            $notificationService->borrowingItemStatusChanged(
                                $lockedItem,
                                $oldStatus,
                                $lockedItem->status
                            );

                            $updatedCount++;
                        }

                        // Recalculate the overdue fine every time the command runs.
                        $fineManagementService->updateOverdueFine($lockedItem);
                    });
                }
            });

        $this->info("Overdue tracking completed. {$updatedCount} item(s) marked as overdue.");

        return self::SUCCESS;
    }
}

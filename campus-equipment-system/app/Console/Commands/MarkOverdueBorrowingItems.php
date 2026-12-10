<?php

namespace App\Console\Commands;

use App\Models\BorrowingItem;
use Illuminate\Console\Command;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;

class MarkOverdueBorrowingItems extends Command
{
    protected $signature = 'app:mark-overdue-borrowing-items';

    protected $description = 'Automatically mark issued borrowing items as overdue when their expected return date has passed';

    public function handle(NotificationService $notificationService): int
    {
        $updatedCount = 0;

        BorrowingItem::query()
            ->where('status', 'issued')
            ->whereNull('actual_return_date')
            ->whereDate('expected_return_date', '<', today())
            ->orderBy('id')
            ->chunkById(100, function ($items) use (
                &$updatedCount,
                $notificationService
            ) {
                foreach ($items as $item) {
                    DB::transaction(function () use (
                        $item,
                        &$updatedCount,
                        $notificationService
                    ) {
                        $lockedItem = BorrowingItem::whereKey($item->id)
                            ->lockForUpdate()
                            ->first();

                        // Recheck the conditions after acquiring the lock.
                        if (
                            !$lockedItem ||
                            $lockedItem->status !== 'issued' ||
                            $lockedItem->actual_return_date !== null ||
                            !$lockedItem->expected_return_date ||
                            $lockedItem->expected_return_date->toDateString() >= today()->toDateString()
                        ) {
                            return;
                        }

                        $oldStatus = $lockedItem->status;

                        $lockedItem->status = 'overdue';
                        $lockedItem->saveOrFail();

                        // Notify the borrower about the overdue equipment.
                        $notificationService->borrowingItemStatusChanged(
                            $lockedItem,
                            $oldStatus,
                            $lockedItem->status
                        );

                        $updatedCount++;
                    });
                }
            });

        $this->info("Overdue tracking completed. {$updatedCount} item(s) marked as overdue.");

        return self::SUCCESS;
    }
}

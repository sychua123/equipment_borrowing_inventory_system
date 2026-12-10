<?php

namespace App\Patterns\Observer;

use App\Models\Equipment;
use App\Models\Notification;
use App\Models\User;
use Throwable;

class LostOrDisposedAlertObserver implements StatusObserver
{
    public function update(
        Equipment $equipment,
        string $oldStatus,
        string $newStatus,
        ?int $changedBy,
        ?string $remarks
    ): void {
        if (! in_array($newStatus, ['lost', 'retired'], true)) {
            return;
        }

        try {
            foreach (User::where('role', 'admin')->get() as $admin) {
                $notification = new Notification();

                $notification->forceFill([
                    'user_id' => $admin->id,
                    'title' => 'Equipment marked as '.$newStatus,
                    'message' => "{$equipment->equipment_name} ({$equipment->asset_tag}) was marked as {$newStatus}.",
                    'notification_type' => 'equipment_status',
                    'is_read' => false,
                ])->save();
            }
        } catch (Throwable $e) {
            // An alert failure must never block the status change itself.
            report($e);
        }
    }
}

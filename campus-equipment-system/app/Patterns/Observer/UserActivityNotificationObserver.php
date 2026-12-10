<?php

namespace App\Patterns\Observer;

use App\Models\Notification;
use App\Models\User;
use Throwable;

class UserActivityNotificationObserver implements UserObserver
{
    public function update(User $targetUser, string $event, ?User $performedBy = null, array $changes = []): void
    {
        try {
            if ($event === 'created') {
                $notification = new Notification();
                $notification->forceFill([
                    'user_id' => $targetUser->id,
                    'title' => 'Welcome to Inventory Management System',
                    'message' => "Your {$targetUser->role} account has been created by " . ($performedBy?->name ?? 'System') . '.',
                    'notification_type' => 'account_created',
                    'is_read' => false,
                ])->save();
            }

            if ($event === 'updated' && ! empty($changes)) {
                $changedFields = implode(', ', array_keys($changes));
                $notification = new Notification();
                $notification->forceFill([
                    'user_id' => $targetUser->id,
                    'title' => 'Account profile updated',
                    'message' => "Your account details ({$changedFields}) were updated by " . ($performedBy?->name ?? 'System') . '.',
                    'notification_type' => 'account_updated',
                    'is_read' => false,
                ])->save();
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
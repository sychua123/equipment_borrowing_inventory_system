<?php

namespace App\Patterns\Observer;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Throwable;

class UserDeactivationObserver implements UserObserver
{
    public function update(User $targetUser, string $event, ?User $performedBy = null, array $changes = []): void
    {
        if ($event !== 'inactive') {
            return;
        }

        try {
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $targetUser->id)
                    ->delete();
            }

            if ($performedBy && $performedBy->isStaff()) {
                foreach (User::where('role', 'admin')->where('account_status', 'active')->get() as $admin) {
                    $notification = new Notification();
                    $notification->forceFill([
                        'user_id' => $admin->id,
                        'title' => 'Student account deactivated by Staff',
                        'message' => "Staff {$performedBy->name} deactivated student {$targetUser->name} ({$targetUser->email}).",
                        'notification_type' => 'user_management',
                        'is_read' => false,
                    ])->save();
                }
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
<?php
// Author: Lai Chee Kit
// Module 4: the in-app notification list (the bell in the menu)

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->ticketNotifications()->orderByDesc('id')->paginate(5),
        ]);
    }

    
    // Open a notification: mark it as read, then redirect
    // to the relevant Module 2 or Module 4 page.
    public function open(Request $request, Notification $notification): RedirectResponse
    {
        // A user may open only their own notifications.
        abort_unless(
            $notification->user_id === $request->user()->id,
            403
        );

        // Mark the notification as read.
        if ($notification->isUnread()) {
            $notification->markAsRead();
        }

        // Redirect according to notification type.
        return match ($notification->notification_type) {
            'fine_issued' => redirect()->route('fines.index'),

            'borrowing_status' => redirect()->route('borrowings.index'),

            // Preserve Module 4 ticket notifications.
            'new_ticket',
            'new_reply',
            'status_changed' => $notification->ticket_id
                ? redirect()->route('tickets.show', $notification->ticket_id)
                : redirect()->route('notifications.index'),

            default => redirect()->route('notifications.index'),
        };
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->ticketNotifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return redirect()->route('notifications.index')->with('success', 'All notifications were marked as read.');
    }
}

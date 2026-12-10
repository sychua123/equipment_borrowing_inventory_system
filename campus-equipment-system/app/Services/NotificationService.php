<?php
// Author: Lai Chee Kit
// Module 4: creates the in-app (bell) notifications.
// A notification is created for a new ticket, a new reply, and a status change.

namespace App\Services;

use App\Models\Notification;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Fine;
use App\Models\BorrowingItem;
use Illuminate\Support\Collection;

class NotificationService
{
    // The short title shown in the notification list, for each notification type
    private const TITLES = [
        'new_ticket' => 'New ticket',
        'new_reply' => 'New reply',
        'status_changed' => 'Status changed',
        'fine_issued' => 'New fine issued',
    ];

    private const BORROWING_STATUS_TITLES = [
        'approved' => 'Borrowing approved',
        'rejected' => 'Borrowing rejected',
        'issued' => 'Equipment issued',
        'overdue' => 'Equipment overdue',
        'returned' => 'Equipment returned',
        'lost' => 'Equipment marked as lost',
    ];

    // New ticket -> tell every Admin
    public function ticketSubmitted(Ticket $ticket): void
    {
        $this->send($this->admins(), $ticket, 'new_ticket', "New ticket #{$ticket->id}: {$ticket->subject}");
    }

    // New reply -> tell the other side
    public function replyAdded(Ticket $ticket, TicketReply $reply): void
    {
        $writer = $reply->user;

        if ($writer->id === $ticket->user_id) {
            $this->send($this->admins(), $ticket, 'new_reply', "{$writer->name} replied on ticket #{$ticket->id}");
        } else {
            $this->send([$ticket->user], $ticket, 'new_reply', "The Admin replied on your ticket #{$ticket->id}");
        }
    }

    // Status change -> tell the other side. $actor is null when the system auto-closed the ticket.
    public function statusChanged(Ticket $ticket, ?User $actor): void
    {
        $status = Ticket::label($ticket->status);

        if ($actor !== null && $actor->id === $ticket->user_id) {
            $this->send($this->admins(), $ticket, 'status_changed', "Ticket #{$ticket->id} was changed to {$status} by {$actor->name}");
        } else {
            $how = $actor === null ? ' automatically' : '';
            $this->send([$ticket->user], $ticket, 'status_changed', "Your ticket #{$ticket->id} was changed to {$status}{$how}");
        }
    }

    /**
     * Notify the borrower when a new fine is issued.
     *
     * Supports overdue, damage and lost equipment fines.
     */
    public function fineIssued(Fine $fine): void
    {
        $fine->loadMissing(
            'borrowingItem.equipment',
            'borrowingItem.borrowingRequest.user'
        );

        $item = $fine->borrowingItem;
        $borrower = $item?->borrowingRequest?->user;

        if (!$borrower) {
            throw new \RuntimeException(
                'Cannot create fine notification: borrower not found.'
            );
        }

        $equipmentName = $item->equipment?->equipment_name
            ?? 'Borrowed equipment';

        $amount = number_format((float) $fine->fine_amount, 2);

        Notification::create([
            'user_id' => $borrower->id,
            'ticket_id' => null,
            'title' => self::TITLES['fine_issued'],
            'message' => "A new {$fine->fine_type} fine of RM{$amount} has been issued for {$equipmentName}. Please check your fines for details.",
            'notification_type' => 'fine_issued',
            'is_read' => false,
        ]);
    }

    /**
     * Notify the borrower when an item's borrowing status changes.
     */
    public function borrowingItemStatusChanged(
        BorrowingItem $item,
        string $oldStatus,
        string $newStatus
    ): void {
        // Do not notify if the status has not changed.
        if ($oldStatus === $newStatus) {
            return;
        }

        // Only notify for the supported status changes.
        if (!isset(self::BORROWING_STATUS_TITLES[$newStatus])) {
            return;
        }

        $item->loadMissing([
            'equipment',
            'borrowingRequest.user',
        ]);

        $borrower = $item->borrowingRequest?->user;

        if (!$borrower) {
            throw new \RuntimeException(
                'Cannot create borrowing status notification: borrower not found.'
            );
        }

        $equipmentName = $item->equipment?->equipment_name
            ?? 'Borrowed equipment';

        $title = self::BORROWING_STATUS_TITLES[$newStatus];

        $message = "The status of {$equipmentName} has changed from "
            . ucfirst($oldStatus)
            . ' to '
            . ucfirst($newStatus)
            . '.';

        Notification::create([
            'user_id' => $borrower->id,
            'ticket_id' => null,
            'title' => $title,
            'message' => $message,
            'notification_type' => 'borrowing_status',
            'is_read' => false,
        ]);
    }

    // PLACEHOLDER: how to find the Admins depends on Module 1's users table
    private function admins(): Collection
    {
        return User::query()->where('role', 'admin')->get();
    }

    private function send(iterable $users, Ticket $ticket, string $type, string $message): void
    {
        foreach ($users as $user) {
            Notification::create([
                'user_id' => $user->id,
                'ticket_id' => $ticket->id,
                'title' => self::TITLES[$type],
                'message' => $message,
                'notification_type' => $type,
                'is_read' => false,
            ]);
        }
    }
}

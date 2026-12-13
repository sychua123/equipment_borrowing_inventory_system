<?php

namespace Database\Seeders;

use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class Module4Seeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $staff = User::where('email', 'staff@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $samples = [
            [
                $student, 'Fault', 'high', 7,
                'Projector shows no image',
                'The projector powers on but the screen stays blank, even after changing the HDMI cable.',
                'open', 1, null
            ],
            [
                $student, 'Usage Problem', 'low', null,
                'How do I extend my borrowing period?',
                'I need the camera for two more days for my assignment shooting.',
                'in_progress', 3, null
            ],
            [
                $staff, 'General Feedback', 'medium', null,
                'Please add more HDMI adapters',
                'Lab 3 often runs out of USB-C to HDMI adapters during presentation weeks.',
                'open', 2, null
            ],
            [
                $staff, 'Fault', 'high', 4,
                'Laptop does not charge',
                'The charging light stays off with two different chargers.',
                'in_progress', 5, null
            ],
            [
                $student, 'Fault', 'medium', 7,
                'Projector remote is missing',
                'The remote control was not in the bag when I collected the projector.',
                'resolved', 6, 2
            ],
            [
                $student, 'Fault', 'medium', 11,
                'Camera battery drains quickly',
                'A full battery lasts only about 20 minutes.',
                'resolved', 12, 9
            ],
            [
                $staff, 'Usage Problem', 'low', null,
                'Cannot find the oscilloscope manual',
                'Is there a PDF manual for the digital oscilloscope?',
                'closed', 10, 8
            ],
            [
                $student, 'Fault', 'low', 9,
                'Old projector has a dim lamp',
                'The picture is hard to see even in a dark room.',
                'closed', 13, 11
            ],
            [
                $staff, 'General Feedback', 'low', null,
                'Borrowing counter opening hours',
                'Could the counter open until 6 pm on Fridays?',
                'open', 0, null
            ],
        ];

        foreach ($samples as [
            $owner,
            $category,
            $priority,
            $equipmentId,
            $title,
            $description,
            $status,
            $submittedDaysAgo,
            $resolvedDaysAgo
        ]) {
            // Avoid creating duplicate demo tickets.
            $ticket = Ticket::firstOrNew([
                'user_id' => $owner->id,
                'subject' => $title,
            ]);

            if (! $ticket->exists) {
                $ticket->category = $category;
                $ticket->priority = $priority;
                $ticket->equipment_id = $equipmentId;
                $ticket->description = $description;
                $ticket->status = $status;

                $ticket->created_at = Carbon::now()
                    ->subDays($submittedDaysAgo);

                $ticket->resolved_at = $resolvedDaysAgo === null
                    ? null
                    : Carbon::now()->subDays($resolvedDaysAgo);

                $ticket->closed_at = $status === 'closed'
                    ? Carbon::now()->subDays($resolvedDaysAgo - 1)
                    : null;

                $ticket->save();
            }

            // Create the first admin reply for non-open tickets.
            if ($status !== 'open') {
                $this->createReply(
                    $ticket,
                    $admin,
                    'Thank you for the report. We are looking into it.',
                    $submittedDaysAgo
                );
            }

            // Create the resolution reply and notification.
            if ($resolvedDaysAgo !== null) {
                $this->createReply(
                    $ticket,
                    $admin,
                    'This has been handled. Please confirm that the problem is solved.',
                    $resolvedDaysAgo
                );

                Notification::firstOrCreate(
                    [
                        'user_id' => $owner->id,
                        'ticket_id' => $ticket->id,
                        'notification_type' => 'status_changed',
                        'title' => 'Status changed',
                    ],
                    [
                        'message' => "Your ticket #{$ticket->id} was changed to Resolved",
                        'is_read' => false,
                    ]
                );
            }

            // Notify the admin about new open tickets.
            if ($status === 'open') {
                Notification::firstOrCreate(
                    [
                        'user_id' => $admin->id,
                        'ticket_id' => $ticket->id,
                        'notification_type' => 'new_ticket',
                        'title' => 'New ticket',
                    ],
                    [
                        'message' => "New ticket #{$ticket->id}: {$ticket->subject}",
                        'is_read' => false,
                    ]
                );
            }
        }

        $this->command->info('Module 4 demo data seeded successfully.');
    }

    private function createReply(
        Ticket $ticket,
        User $writer,
        string $message,
        int $daysAgo
    ): void {
        $ticket->replies()->firstOrCreate(
            [
                'user_id' => $writer->id,
                'message' => $message,
            ],
            [
                'created_at' => Carbon::now()->subDays($daysAgo),
            ]
        );
    }
}

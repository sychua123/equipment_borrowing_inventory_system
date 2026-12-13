<?php

namespace Database\Seeders\Module2;

use App\Models\BorrowingRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class BorrowingRequestSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $staff = User::where('email', 'staff@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $requests = [
            [
                'user' => $student,
                'approved_by' => null,
                'days_ago' => 0,
                'borrow_days_from_now' => 1,
                'status' => 'pending',
                'approved_days_ago' => null,
                'rejection_reason' => null,
                'remarks' => 'Demo request - pending approval.',
            ],
            [
                'user' => $staff,
                'approved_by' => $admin->id,
                'days_ago' => 3,
                'borrow_days_from_now' => 0,
                'status' => 'approved',
                'approved_days_ago' => 2,
                'rejection_reason' => null,
                'remarks' => 'Demo request - approved.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 4,
                'borrow_days_from_now' => -2,
                'status' => 'partially_approved',
                'approved_days_ago' => 3,
                'rejection_reason' => null,
                'remarks' => 'Demo request - partially approved.',
            ],
            [
                'user' => $staff,
                'approved_by' => $admin->id,
                'days_ago' => 8,
                'borrow_days_from_now' => -5,
                'status' => 'issued',
                'approved_days_ago' => 7,
                'rejection_reason' => null,
                'remarks' => 'Demo request - equipment issued.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 12,
                'borrow_days_from_now' => -9,
                'status' => 'partially_returned',
                'approved_days_ago' => 11,
                'rejection_reason' => null,
                'remarks' => 'Demo request - partially returned.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 18,
                'borrow_days_from_now' => -15,
                'status' => 'returned',
                'approved_days_ago' => 17,
                'rejection_reason' => null,
                'remarks' => 'Demo request - fully returned.',
            ],
            [
                'user' => $staff,
                'approved_by' => $admin->id,
                'days_ago' => 20,
                'borrow_days_from_now' => -17,
                'status' => 'issued',
                'approved_days_ago' => 19,
                'rejection_reason' => null,
                'remarks' => 'Demo request - overdue equipment.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 5,
                'borrow_days_from_now' => 2,
                'status' => 'rejected',
                'approved_days_ago' => 4,
                'rejection_reason' => 'The requested equipment is unavailable.',
                'remarks' => 'Demo request - rejected.',
            ],
            [
                'user' => $staff,
                'approved_by' => null,
                'days_ago' => 10,
                'borrow_days_from_now' => -2,
                'status' => 'cancelled',
                'approved_days_ago' => null,
                'rejection_reason' => null,
                'remarks' => 'Demo request - cancelled.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 15,
                'borrow_days_from_now' => -12,
                'status' => 'returned',
                'approved_days_ago' => 14,
                'rejection_reason' => null,
                'remarks' => 'Demo request - damaged equipment returned.',
            ],
            [
                'user' => $student,
                'approved_by' => $admin->id,
                'days_ago' => 25,
                'borrow_days_from_now' => -22,
                'status' => 'lost',
                'approved_days_ago' => 24,
                'rejection_reason' => null,
                'remarks' => 'Demo request - lost equipment.',
            ],
        ];

        foreach ($requests as $data) {
            $requestDate = now()->subDays($data['days_ago']);

            $request = BorrowingRequest::firstOrNew([
                'user_id' => $data['user']->id,
                'remarks' => $data['remarks'],
            ]);

            if (!$request->exists) {
                $request->fill([
                    'approved_by' => $data['approved_by'],
                    'request_date' => $requestDate,
                    'requested_borrow_date' => $requestDate
                        ->copy()
                        ->addDays($data['borrow_days_from_now'] + $data['days_ago']),
                    'approved_at' => $data['approved_days_ago'] !== null
                        ? now()->subDays($data['approved_days_ago'])
                        : null,
                    'status' => $data['status'],
                    'rejection_reason' => $data['rejection_reason'],
                    'remarks' => $data['remarks'],
                ]);

                $request->save();
            }
        }

        $this->command->info('Module 2 borrowing request demo data seeded successfully.');
    }
}

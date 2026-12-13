<?php

namespace Database\Seeders\Module2;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class BorrowingItemSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $student = User::where('email', 'student@example.com')->firstOrFail();
        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        $requests = [
            'pending' => [
                $student, 'Demo request - pending approval.'
            ],
            'approved' => [
                $staff, 'Demo request - approved.'
            ],
            'partially_approved' => [
                $student, 'Demo request - partially approved.'
            ],
            'issued' => [
                $staff, 'Demo request - equipment issued.'
            ],
            'partially_returned' => [
                $student, 'Demo request - partially returned.'
            ],
            'returned' => [
                $student, 'Demo request - fully returned.'
            ],
            'overdue' => [
                $staff, 'Demo request - overdue equipment.'
            ],
            'rejected' => [
                $student, 'Demo request - rejected.'
            ],
            'cancelled' => [
                $staff, 'Demo request - cancelled.'
            ],
            'lost' => [
                $student, 'Demo request - lost equipment.'
            ],
            'damaged_return' => [
                $student, 'Demo request - damaged equipment returned.'
            ],
        ];

        $requestModels = [];

        foreach ($requests as $key => [$user, $remarks]) {
            $requestModels[$key] = BorrowingRequest::where('user_id', $user->id)
                ->where('remarks', $remarks)
                ->firstOrFail();
        }

        // Equipment IDs refer to the fixed equipment records in EquipmentSeeder.
        $items = [
            // Pending request
            [
                'request' => 'pending',
                'equipment_id' => 5,
                'status' => 'pending',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => 8,
                'condition' => null,
                'remarks' => 'Waiting for admin approval.',
            ],

            // Approved request
            [
                'request' => 'approved',
                'equipment_id' => 6,
                'status' => 'approved',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => 7,
                'condition' => null,
                'remarks' => 'Approved and waiting for collection.',
            ],

            // Partially approved request
            [
                'request' => 'partially_approved',
                'equipment_id' => 10,
                'status' => 'approved',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => 5,
                'condition' => null,
                'remarks' => 'This item was approved.',
            ],
            [
                'request' => 'partially_approved',
                'equipment_id' => 12,
                'status' => 'rejected',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => 5,
                'condition' => null,
                'remarks' => 'This item was rejected due to unavailability.',
            ],

            // Issued request
            [
                'request' => 'issued',
                'equipment_id' => 2,
                'status' => 'issued',
                'borrow_days_ago' => 5,
                'return_days_ago' => null,
                'due_days_from_now' => 2,
                'condition' => null,
                'remarks' => 'Equipment successfully issued.',
            ],
            [
                'request' => 'issued',
                'equipment_id' => 3,
                'status' => 'issued',
                'borrow_days_ago' => 5,
                'return_days_ago' => null,
                'due_days_from_now' => 2,
                'condition' => null,
                'remarks' => 'Second equipment successfully issued.',
            ],

            // Partially returned request
            [
                'request' => 'partially_returned',
                'equipment_id' => 7,
                'status' => 'returned',
                'borrow_days_ago' => 8,
                'return_days_ago' => 2,
                'due_days_from_now' => -1,
                'condition' => 'good',
                'remarks' => 'First item returned successfully.',
            ],
            [
                'request' => 'partially_returned',
                'equipment_id' => 14,
                'status' => 'issued',
                'borrow_days_ago' => 8,
                'return_days_ago' => null,
                'due_days_from_now' => 2,
                'condition' => null,
                'remarks' => 'Second item has not been returned.',
            ],

            // Fully returned request
            [
                'request' => 'returned',
                'equipment_id' => 10,
                'status' => 'returned',
                'borrow_days_ago' => 14,
                'return_days_ago' => 7,
                'due_days_from_now' => -8,
                'condition' => 'good',
                'remarks' => 'Equipment returned in good condition.',
            ],

            // Overdue request
            [
                'request' => 'overdue',
                'equipment_id' => 16,
                'status' => 'overdue',
                'borrow_days_ago' => 10,
                'return_days_ago' => null,
                'due_days_from_now' => -3,
                'condition' => null,
                'remarks' => 'Equipment has exceeded its return date.',
            ],

            // Rejected request
            [
                'request' => 'rejected',
                'equipment_id' => 13,
                'status' => 'rejected',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => 5,
                'condition' => null,
                'remarks' => 'Equipment request rejected.',
            ],

            // Cancelled request
            [
                'request' => 'cancelled',
                'equipment_id' => 17,
                'status' => 'cancelled',
                'borrow_days_ago' => null,
                'return_days_ago' => null,
                'due_days_from_now' => -1,
                'condition' => null,
                'remarks' => 'Request cancelled.',
            ],

            // Damaged equipment returned
            [
                'request' => 'damaged_return',
                'equipment_id' => 1,
                'status' => 'returned',
                'borrow_days_ago' => 12,
                'return_days_ago' => 3,
                'due_days_from_now' => -3,
                'condition' => 'minor_damage',
                'remarks' => 'Equipment returned with minor damage. Awaiting maintenance.',
            ],

            // Lost request
            [
                'request' => 'lost',
                'equipment_id' => 11,
                'status' => 'lost',
                'borrow_days_ago' => 20,
                'return_days_ago' => null,
                'due_days_from_now' => -10,
                'condition' => 'lost',
                'remarks' => 'Equipment reported lost.',
            ],
        ];

        foreach ($items as $data) {
            $request = $requestModels[$data['request']];

            $borrowDate = $data['borrow_days_ago'] !== null
                ? now()->subDays($data['borrow_days_ago'])
                : null;

            $expectedReturnDate = now()->addDays($data['due_days_from_now']);

            $actualReturnDate = $data['return_days_ago'] !== null
                ? now()->subDays($data['return_days_ago'])
                : null;

            $item = BorrowingItem::firstOrNew([
                'borrowing_request_id' => $request->id,
                'equipment_id' => $data['equipment_id'],
            ]);

            if (!$item->exists) {
                $item->fill([
                    'issued_by' => $borrowDate ? $admin->id : null,
                    'received_by' => $actualReturnDate ? $admin->id : null,
                    'borrow_date' => $borrowDate,
                    'expected_return_date' => $expectedReturnDate,
                    'actual_return_date' => $actualReturnDate,
                    'return_condition' => $data['condition'],
                    'damage_report_sync_status' => 'not_required',
                    'status' => $data['status'],
                    'remarks' => $data['remarks'],
                ]);

                $item->save();
            }
        }

        $this->command->info('Module 2 borrowing item demo data seeded successfully.');
    }
}

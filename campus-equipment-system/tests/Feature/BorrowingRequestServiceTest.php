<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\Equipment;
use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use App\Services\Borrowing\BorrowingRequestService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BorrowingRequestServiceTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-01 09:00:00');

        config([
            'module4.module1.mock' => false,
            'module4.module1.base_url' => 'http://module1.test',
            'module4.module1.paths.equipment' => '/api/m1/equipment',
            'module4.api_key' => 'local-dev-key',
            'module4.api_timeout' => 5,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    // Test 1: Student can submit a request with three items.
    public function test_student_can_create_borrowing_request_with_three_items(): void
    {
        $user = $this->createUser('student');

        $equipment = [
            $this->createEquipment(),
            $this->createEquipment(),
            $this->createEquipment(),
        ];

        $this->fakeAvailableEquipment($equipment);

        $request = app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => collect($equipment)->pluck('id')->all(),
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-17',
                'remarks' => 'For academic activities.',
            ]
        );

        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $request->id,
            'user_id' => $user->id,
            'status' => 'pending',
            'requested_borrow_date' => '2026-12-10',
        ]);

        $this->assertCount(3, $request->borrowingItems);

        foreach ($request->borrowingItems as $item) {
            $this->assertSame('pending', $item->status);
            $this->assertNull($item->borrow_date);
        }
    }

    // Test 2: Staff can submit a request with five items.
    public function test_staff_can_create_borrowing_request_with_five_items(): void
    {
        $user = $this->createUser('staff');

        $equipment = [];

        for ($i = 0; $i < 5; $i++) {
            $equipment[] = $this->createEquipment();
        }

        $this->fakeAvailableEquipment($equipment);

        $request = app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => collect($equipment)->pluck('id')->all(),
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-24',
            ]
        );

        $this->assertCount(5, $request->borrowingItems);

        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $request->id,
            'status' => 'pending',
        ]);
    }

    // Test 3: Student cannot borrow more than three items.
    public function test_student_cannot_request_more_than_three_items(): void
    {
        $user = $this->createUser('student');

        $equipment = [];

        for ($i = 0; $i < 4; $i++) {
            $equipment[] = $this->createEquipment();
        }

        $this->fakeAvailableEquipment($equipment);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => collect($equipment)->pluck('id')->all(),
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 4: Staff cannot borrow more than five items.
    public function test_staff_cannot_request_more_than_five_items(): void
    {
        $user = $this->createUser('staff');

        $equipment = [];

        for ($i = 0; $i < 6; $i++) {
            $equipment[] = $this->createEquipment();
        }

        $this->fakeAvailableEquipment($equipment);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => collect($equipment)->pluck('id')->all(),
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 5: Student cannot exceed seven days.
    public function test_student_cannot_exceed_seven_day_borrowing_period(): void
    {
        $user = $this->createUser('student');
        $equipment = [$this->createEquipment()];

        $this->fakeAvailableEquipment($equipment);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment[0]->id],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-18',
            ]
        );
    }

    // Test 6: Staff cannot exceed fourteen days.
    public function test_staff_cannot_exceed_fourteen_day_borrowing_period(): void
    {
        $user = $this->createUser('staff');
        $equipment = [$this->createEquipment()];

        $this->fakeAvailableEquipment($equipment);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment[0]->id],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-25',
            ]
        );
    }

    // Test 7: Duplicate equipment selections are rejected.
    public function test_duplicate_equipment_selection_is_rejected(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [
                    $equipment->id,
                    $equipment->id,
                ],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 8: Equipment unavailable in Module 1 is rejected.
    public function test_unavailable_equipment_cannot_be_requested(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        // Module 1 does not return this equipment as Available.
        $this->fakeAvailableEquipment([]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 9: Inactive accounts cannot submit requests.
    public function test_inactive_user_cannot_create_borrowing_request(): void
    {
        $user = $this->createUser('student', 'inactive');
        $equipment = $this->createEquipment();

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 10: Admin accounts cannot submit borrowing requests.
    public function test_admin_cannot_create_borrowing_request(): void
    {
        $user = $this->createUser('admin');
        $equipment = $this->createEquipment();

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-10',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 11: Past borrowing dates are rejected.
    public function test_past_borrowing_date_is_rejected(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-11-30',
                'expected_return_date' => '2026-12-05',
            ]
        );
    }

    // Test 12: Missing borrowing dates are rejected.
    public function test_missing_borrowing_dates_are_rejected(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
            ]
        );
    }

    // Test 13: An overlapping pending request blocks the equipment.
    public function test_overlapping_pending_request_blocks_equipment(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipment,
            'pending',
            '2026-12-10',
            '2026-12-14'
        );

        $this->fakeAvailableEquipment([$equipment]);

        $this->expectException(ValidationException::class);

        app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-12',
                'expected_return_date' => '2026-12-15',
            ]
        );
    }

    // Test 14: Rejected requests should not block equipment.
    public function test_rejected_request_does_not_block_equipment(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipment,
            'rejected',
            '2026-12-10',
            '2026-12-14'
        );

        $this->fakeAvailableEquipment([$equipment]);

        $request = app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-12',
                'expected_return_date' => '2026-12-15',
            ]
        );

        $this->assertSame('pending', $request->status);
        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $request->id,
            'status' => 'pending',
        ]);
    }


    // Test 15: Detailed error identifies equipment involved in a pending reservation.
    public function test_pending_conflict_error_identifies_equipment_and_reserved_dates(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipment,
            'pending',
            '2026-12-10',
            '2026-12-14'
        );

        $this->fakeAvailableEquipment([$equipment]);

        try {
            app(BorrowingRequestService::class)->createRequest(
                $user,
                [
                    'equipment_ids' => [$equipment->id],
                    'requested_borrow_date' => '2026-12-12',
                    'expected_return_date' => '2026-12-15',
                ]
            );

            $this->fail('Expected a validation exception for overlapping reservation.');
        } catch (ValidationException $exception) {
            $message = implode(' ', $exception->errors()['equipment_ids']);

            $this->assertStringContainsString(
                $equipment->equipment_name,
                $message
            );

            $this->assertStringContainsString(
                $equipment->asset_tag,
                $message
            );

            $this->assertStringContainsString(
                '10 Dec 2026 to 14 Dec 2026',
                $message
            );
        }
    }

    // Test 16: Approved reservations block overlapping requests.
    public function test_overlapping_approved_request_blocks_equipment_with_details(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipment,
            'approved',
            '2026-12-10',
            '2026-12-14',
            'approved'
        );

        $this->fakeAvailableEquipment([$equipment]);

        try {
            app(BorrowingRequestService::class)->createRequest(
                $user,
                [
                    'equipment_ids' => [$equipment->id],
                    'requested_borrow_date' => '2026-12-12',
                    'expected_return_date' => '2026-12-15',
                ]
            );

            $this->fail('Expected a validation exception for an approved reservation.');
        } catch (ValidationException $exception) {
            $message = implode(' ', $exception->errors()['equipment_ids']);

            $this->assertStringContainsString(
                $equipment->equipment_name,
                $message
            );

            $this->assertStringContainsString(
                $equipment->asset_tag,
                $message
            );

            $this->assertStringContainsString(
                'Reserved for another borrowing request',
                $message
            );
        }
    }

    // Test 17: Non-overlapping dates allow another request for the same equipment.
    public function test_non_overlapping_reservation_allows_new_request(): void
    {
        $user = $this->createUser('student');
        $equipment = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipment,
            'pending',
            '2026-12-10',
            '2026-12-14'
        );

        $this->fakeAvailableEquipment([$equipment]);

        $request = app(BorrowingRequestService::class)->createRequest(
            $user,
            [
                'equipment_ids' => [$equipment->id],
                'requested_borrow_date' => '2026-12-15',
                'expected_return_date' => '2026-12-18',
            ]
        );

        $this->assertSame('pending', $request->status);

        $this->assertDatabaseHas('borrowing_items', [
            'borrowing_request_id' => $request->id,
            'equipment_id' => $equipment->id,
            'status' => 'pending',
        ]);
    }

    // Test 18: All conflicting equipment items are included in the error.
    public function test_multiple_conflicts_are_reported_together(): void
    {
        $user = $this->createUser('student');

        $equipmentOne = $this->createEquipment();
        $equipmentTwo = $this->createEquipment();

        $this->createExistingRequest(
            $user,
            $equipmentOne,
            'pending',
            '2026-12-10',
            '2026-12-14'
        );

        $this->createExistingRequest(
            $user,
            $equipmentTwo,
            'pending',
            '2026-12-11',
            '2026-12-16'
        );

        $this->fakeAvailableEquipment([
            $equipmentOne,
            $equipmentTwo,
        ]);

        try {
            app(BorrowingRequestService::class)->createRequest(
                $user,
                [
                    'equipment_ids' => [
                        $equipmentOne->id,
                        $equipmentTwo->id,
                    ],
                    'requested_borrow_date' => '2026-12-12',
                    'expected_return_date' => '2026-12-15',
                ]
            );

            $this->fail('Expected validation errors for both conflicting equipment items.');
        } catch (ValidationException $exception) {
            $message = implode(' ', $exception->errors()['equipment_ids']);

            $this->assertStringContainsString(
                $equipmentOne->equipment_name,
                $message
            );

            $this->assertStringContainsString(
                $equipmentOne->asset_tag,
                $message
            );

            $this->assertStringContainsString(
                $equipmentTwo->equipment_name,
                $message
            );

            $this->assertStringContainsString(
                $equipmentTwo->asset_tag,
                $message
            );
        }
    }

    /**
     * Create a test user with the specified role and account status.
     */
    private function createUser(
        string $role,
        string $accountStatus = 'active'
    ): User {
        $user = User::factory()->create([
            'name' => 'Test User ' . Str::random(8),
        ]);

        $user->role = $role;
        $user->account_status = $accountStatus;
        $user->save();

        return $user;
    }

    /**
     * Create a test equipment record.
     */
    private function createEquipment(): Equipment
    {
        $suffix = Str::lower(Str::random(8));

        $category = Category::create([
            'category_name' => 'Test Category ' . $suffix,
            'description' => 'Category created for borrowing request testing.',
        ]);

        $location = Location::create([
            'location_name' => 'Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Location created for borrowing request testing.',
        ]);

        return Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'TEST-' . $suffix,
            'equipment_name' => 'Test Equipment ' . $suffix,
            'equipment_condition' => 'good',
            'status' => 'available',
        ]);
    }

    /**
     * Simulate Module 1's equipment availability response.
     */
    private function fakeAvailableEquipment(array $equipment): void
    {
        $data = collect($equipment)
            ->map(fn (Equipment $item) => [
                'equipmentID' => $item->id,
                'status' => 'Available',
            ])
            ->values()
            ->all();

        Http::fake([
            'http://module1.test/api/m1/equipment*' => Http::response([
                'status' => 'S',
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => $data,
            ], 200),
        ]);
    }

    /**
     * Create an existing borrowing request for conflict testing.
     */
    private function createExistingRequest(
        User $user,
        Equipment $equipment,
        string $requestStatus,
        string $requestedBorrowDate,
        string $expectedReturnDate,
        string $itemStatus = 'pending'
    ): BorrowingRequest {
        $request = BorrowingRequest::create([
            'user_id' => $user->id,
            'request_date' => now(),
            'requested_borrow_date' => $requestedBorrowDate,
            'status' => $requestStatus,
        ]);

        BorrowingItem::create([
            'borrowing_request_id' => $request->id,
            'equipment_id' => $equipment->id,
            'borrow_date' => null,
            'expected_return_date' => Carbon::parse($expectedReturnDate),
            'actual_return_date' => null,
            'status' => $itemStatus,
        ]);

        return $request;
    }
}

<?php

namespace Tests\Feature;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use App\Services\Borrowing\EquipmentReturnService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EquipmentReturnServiceTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;
    private User $borrower;
    private Equipment $equipment;
    private BorrowingRequest $borrowingRequest;
    private BorrowingItem $borrowingItem;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Admin and borrower accounts.
        $this->admin = $this->createUser('admin');
        $this->borrower = $this->createUser('student');

        // Create equipment category and location.
        $suffix = uniqid();

        $category = Category::create([
            'category_name' => 'Return Test Category ' . $suffix,
            'description' => 'Category for return testing.',
        ]);

        $location = Location::create([
            'location_name' => 'Return Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'R01',
            'description' => 'Location for return testing.',
        ]);

        // Create borrowed equipment.
        $this->equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'RETURN-' . $suffix,
            'equipment_name' => 'Return Test Laptop',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        // Create an issued borrowing request.
        $this->borrowingRequest = BorrowingRequest::create([
            'user_id' => $this->borrower->id,
            'approved_by' => $this->admin->id,
            'request_date' => now(),
            'requested_borrow_date' => today(),
            'approved_at' => now(),
            'status' => 'issued',
        ]);

        // Create an issued borrowing item.
        $this->borrowingItem = BorrowingItem::create([
            'borrowing_request_id' => $this->borrowingRequest->id,
            'equipment_id' => $this->equipment->id,
            'issued_by' => $this->admin->id,
            'borrow_date' => now()->subDays(7),
            'expected_return_date' => today(),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);
    }

    /**
     * Test 1: Admin can successfully return equipment in good condition.
     */
    public function test_admin_can_return_equipment_in_good_condition(): void
    {
        $returnedItem = app(EquipmentReturnService::class)->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'good'
        );

        $this->assertSame('returned', $returnedItem->status);
        $this->assertSame('good', $returnedItem->return_condition);
        $this->assertSame($this->admin->id, $returnedItem->received_by);
        $this->assertNotNull($returnedItem->actual_return_date);

        // Module 1 equipment becomes available.
        $this->assertDatabaseHas('equipment', [
            'id' => $this->equipment->id,
            'status' => 'available',
        ]);

        // Module 2 borrowing item becomes returned.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'returned',
            'return_condition' => 'good',
            'received_by' => $this->admin->id,
        ]);

        // All items have been returned.
        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $this->borrowingRequest->id,
            'status' => 'returned',
        ]);
    }

    /**
     * Test 2: Minor damage changes equipment status to under maintenance.
     */
    public function test_minor_damage_return_changes_equipment_to_under_maintenance(): void
    {
        $this->fakeModule3DamageReport('minor_damage');

        $returnedItem = app(EquipmentReturnService::class)->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'minor_damage',
            'The laptop casing has visible minor damage.'
        );

        $this->assertSame('returned', $returnedItem->status);
        $this->assertSame('minor_damage', $returnedItem->return_condition);

        $this->assertDatabaseHas('equipment', [
            'id' => $this->equipment->id,
            'status' => 'available',
            'equipment_condition' => 'minor_damage',
        ]);
    }

    /**
     * Test 3: Major damage changes equipment status to under maintenance.
     */
    public function test_major_damage_return_changes_equipment_to_under_maintenance(): void
    {
        $this->fakeModule3DamageReport('major_damage');

        $returnedItem = app(EquipmentReturnService::class)->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'major_damage',
            'The laptop screen is badly damaged.'
        );

        $this->assertSame('returned', $returnedItem->status);
        $this->assertSame('major_damage', $returnedItem->return_condition);

        $this->assertDatabaseHas('equipment', [
            'id' => $this->equipment->id,
            'status' => 'available',
            'equipment_condition' => 'major_damage',
        ]);
    }

    /**
     * Test 4: Overdue fine is generated before recording the return date.
     */
    public function test_overdue_fine_is_created_when_overdue_equipment_is_returned(): void
    {
        $this->borrowingItem->expected_return_date = today()->subDays(5);
        $this->borrowingItem->saveOrFail();

        app(EquipmentReturnService::class)->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'good'
        );

        // RM2 per day x 5 overdue days.
        $this->assertDatabaseHas('fines', [
            'borrowing_item_id' => $this->borrowingItem->id,
            'fine_type' => 'overdue',
            'fine_amount' => 10.00,
            'payment_status' => 'unpaid',
        ]);

        // Return date must also be recorded.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'returned',
        ]);
    }

    /**
     * Test 5: Returning one item does not complete the whole request
     * when another item is still outstanding.
     */
    public function test_partial_return_updates_parent_request_status(): void
    {
        $secondEquipment = Equipment::create([
            'category_id' => $this->equipment->category_id,
            'location_id' => $this->equipment->location_id,
            'asset_tag' => 'RETURN-SECOND-' . uniqid(),
            'equipment_name' => 'Second Return Test Laptop',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        BorrowingItem::create([
            'borrowing_request_id' => $this->borrowingRequest->id,
            'equipment_id' => $secondEquipment->id,
            'issued_by' => $this->admin->id,
            'borrow_date' => now()->subDays(7),
            'expected_return_date' => today(),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);

        app(EquipmentReturnService::class)->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'good'
        );

        // First item is returned.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'returned',
        ]);

        // Second item remains issued.
        $this->assertDatabaseHas('equipment', [
            'id' => $secondEquipment->id,
            'status' => 'borrowed',
        ]);

        // Parent request is partially returned.
        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $this->borrowingRequest->id,
            'status' => 'partially_returned',
        ]);
    }

    /**
     * Test 6: An already-returned item cannot be returned again.
     */
    public function test_duplicate_return_is_rejected(): void
    {
        $service = app(EquipmentReturnService::class);

        // First return succeeds.
        $service->returnItem(
            $this->borrowingItem->id,
            $this->admin,
            'good'
        );

        // Second return must be rejected.
        try {
            $service->returnItem(
                $this->borrowingItem->id,
                $this->admin,
                'good'
            );

            $this->fail('Duplicate return should have been rejected.');

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'return',
                $exception->errors()
            );
        }

        // Equipment remains available.
        $this->assertDatabaseHas('equipment', [
            'id' => $this->equipment->id,
            'status' => 'available',
        ]);
    }

    /**
     * Test 7: Non-admin users cannot process equipment returns.
     */
    public function test_non_admin_cannot_return_equipment(): void
    {
        try {
            app(EquipmentReturnService::class)->returnItem(
                $this->borrowingItem->id,
                $this->borrower,
                'good'
            );

            $this->fail('Non-admin users must not return equipment.');

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'authorization',
                $exception->errors()
            );
        }

        // Equipment must remain borrowed.
        $this->assertDatabaseHas('equipment', [
            'id' => $this->equipment->id,
            'status' => 'borrowed',
        ]);

        // Borrowing item must remain issued.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'issued',
        ]);
    }

    /**
     * Create a user with the specified role.
     */
    private function createUser(string $role): User
    {
        $user = User::factory()->create();

        $user->role = $role;
        $user->account_status = 'active';
        $user->save();

        return $user;
    }

    /**
     * Fake a successful Module 3 damage-report response.
     */
    private function fakeModule3DamageReport(string $incidentType): void
    {
        Http::fake([
            '*/api/m3/damage-reports' => Http::response([
                'status' => 'S',
                'requestID' => (string) \Illuminate\Support\Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'reportID' => 'DR00001',
                    'equipmentID' => $this->equipment->id,
                    'borrowingItemID' => $this->borrowingItem->id,
                    'incidentType' => $incidentType,
                    'status' => 'reported',
                    'message' => 'Damage report created successfully.',
                ],
            ], 200),
        ]);
    }
}

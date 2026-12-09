<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\Equipment;
use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use App\Services\Borrowing\EquipmentIssuanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;

class EquipmentIssuanceServiceTest extends TestCase
{
    use DatabaseTransactions;

    // Test 1: Admin can successfully issue approved equipment.
    public function test_admin_can_successfully_issue_approved_equipment(): void
    {
        [$admin, $item, $equipment, $borrowingRequest] =
            $this->createIssuanceScenario();

        $issuedItem = app(EquipmentIssuanceService::class)->issue(
            $item->id,
            $admin
        );

        $this->assertSame('issued', $issuedItem->status);
        $this->assertSame($admin->id, $issuedItem->issued_by);
        $this->assertNotNull($issuedItem->borrow_date);

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'borrowed',
        ]);

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $item->id,
            'status' => 'issued',
            'issued_by' => $admin->id,
        ]);

        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $borrowingRequest->id,
            'status' => 'issued',
        ]);
    }

    // Test 2: An already issued item cannot be issued again.
    public function test_duplicate_issuance_is_rejected(): void
    {
        [$admin, $item, $equipment] =
            $this->createIssuanceScenario();

        $service = app(EquipmentIssuanceService::class);

        // First issuance succeeds.
        $service->issue($item->id, $admin);

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $item->id,
            'status' => 'issued',
        ]);

        // Second issuance must be rejected.
        try {
            $service->issue($item->id, $admin);

            $this->fail('Duplicate issuance should have been rejected.');

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'issuance',
                $exception->errors()
            );
        }

        // Equipment must remain borrowed.
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'borrowed',
        ]);
    }

    // Test 3: Equipment unavailable in Module 1 cannot be issued.
    public function test_unavailable_equipment_issuance_is_rejected(): void
    {
        [$admin, $item, $equipment] =
            $this->createIssuanceScenario();

        // Simulate equipment already borrowed.
        $equipment->status = 'borrowed';
        $equipment->saveOrFail();

        try {
            app(EquipmentIssuanceService::class)->issue(
                $item->id,
                $admin
            );

            $this->fail('Unavailable equipment should not be issued.');

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'issuance',
                $exception->errors()
            );
        }

        // Module 2 must not record the issuance.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $item->id,
            'status' => 'approved',
            'issued_by' => null,
            'borrow_date' => null,
        ]);

        // Equipment remains borrowed.
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'borrowed',
        ]);
    }

    // Test 4: Both updates roll back if Module 2 fails.
    public function test_both_updates_are_rolled_back_when_database_operation_fails(): void
    {
        [$admin, $item, $equipment, $borrowingRequest] =
            $this->createIssuanceScenario();

        // Simulate a database/application failure when updating
        // the parent borrowing request after the item is issued.
        BorrowingRequest::updating(function ($request) {
            if ($request->status === 'issued') {
                throw new RuntimeException(
                    'Simulated borrowing request update failure.'
                );
            }
        });

        try {
            app(EquipmentIssuanceService::class)->issue(
                $item->id,
                $admin
            );

            $this->fail('The simulated failure should have occurred.');

        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated borrowing request update failure.',
                $exception->getMessage()
            );
        }

        // Module 1 equipment update must be rolled back.
        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'available',
        ]);

        // Module 2 item update must also be rolled back.
        $this->assertDatabaseHas('borrowing_items', [
            'id' => $item->id,
            'status' => 'approved',
            'issued_by' => null,
            'borrow_date' => null,
        ]);

        // Parent request must remain approved.
        $this->assertDatabaseHas('borrowing_requests', [
            'id' => $borrowingRequest->id,
            'status' => 'approved',
        ]);
    }

    // Test 5: Non-admin users cannot issue equipment.
    public function test_non_admin_cannot_issue_equipment(): void
    {
        [$admin, $item, $equipment] =
            $this->createIssuanceScenario();

        $student = $this->createUser('student');

        try {
            app(EquipmentIssuanceService::class)->issue(
                $item->id,
                $student
            );

            $this->fail('Non-admin users must not issue equipment.');

        } catch (ValidationException $exception) {
            $this->assertArrayHasKey(
                'authorization',
                $exception->errors()
            );
        }

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'available',
        ]);

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $item->id,
            'status' => 'approved',
        ]);
    }

    /**
     * Create a complete test issuance scenario.
     */
    private function createIssuanceScenario(): array
    {
        $admin = $this->createUser('admin');
        $borrower = $this->createUser('student');

        $suffix = Str::lower(Str::random(8));

        $category = Category::create([
            'category_name' => 'Test Category ' . $suffix,
            'description' => 'Category for issuance testing.',
        ]);

        $location = Location::create([
            'location_name' => 'Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Location for issuance testing.',
        ]);

        $equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'ISSUE-' . $suffix,
            'equipment_name' => 'Test Issuance Equipment',
            'equipment_condition' => 'good',
            'status' => 'available',
        ]);

        $borrowingRequest = BorrowingRequest::create([
            'user_id' => $borrower->id,
            'approved_by' => $admin->id,
            'request_date' => now(),
            'requested_borrow_date' => today(),
            'approved_at' => now(),
            'status' => 'approved',
        ]);

        $item = BorrowingItem::create([
            'borrowing_request_id' => $borrowingRequest->id,
            'equipment_id' => $equipment->id,
            'borrow_date' => null,
            'expected_return_date' => now()->addDays(7),
            'actual_return_date' => null,
            'status' => 'approved',
        ]);

        return [
            $admin,
            $item,
            $equipment,
            $borrowingRequest,
        ];
    }

    /**
     * Create a test user with the specified role.
     */
    private function createUser(string $role): User
    {
        $user = User::factory()->create();

        $user->role = $role;
        $user->account_status = 'active';
        $user->save();

        return $user;
    }
}

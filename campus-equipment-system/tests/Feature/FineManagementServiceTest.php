<?php

namespace Tests\Feature;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\Fine;
use App\Models\Location;
use App\Models\User;
use App\Services\FineManagementService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class FineManagementServiceTest extends TestCase
{
    use DatabaseTransactions;

    private User $user;
    private Equipment $equipment;
    private BorrowingItem $borrowingItem;
    private FineManagementService $fineService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fineService = new FineManagementService();

        $this->user = User::create([
            'name' => 'Fine Test User',
            'email' => 'fine-test-' . uniqid() . '@example.com',
            'password' => 'password',
            'student_staff_id' => 'TEST' . random_int(100000, 999999),
            'phone' => '0123456789',
        ]);

        $this->user->role = 'student';
        $this->user->save();

        $category = Category::create([
            'category_name' => 'Test Category',
            'description' => 'Category for fine testing',
        ]);

        $location = Location::create([
            'location_name' => 'Test Location',
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Location for fine testing',
        ]);

        $this->equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'TEST-' . uniqid(),
            'equipment_name' => 'Test Laptop',
            'brand' => 'Test Brand',
            'model' => 'Test Model',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        $borrowingRequest = BorrowingRequest::create([
            'user_id' => $this->user->id,
            'request_date' => now(),
            'status' => 'issued',
        ]);

        $this->borrowingItem = BorrowingItem::create([
            'borrowing_request_id' => $borrowingRequest->id,
            'equipment_id' => $this->equipment->id,
            'borrow_date' => now()->subDays(10),
            'expected_return_date' => now()->subDays(5),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);
    }

    public function test_new_overdue_fine_is_created(): void
    {
        $fine = $this->fineService->updateOverdueFine(
            $this->borrowingItem
        );

        $this->assertNotNull($fine);
        $this->assertEquals('overdue', $fine->fine_type);
        $this->assertEquals('unpaid', $fine->payment_status);
        $this->assertEquals(10.00, (float) $fine->fine_amount);
    }

    public function test_existing_overdue_fine_is_updated_instead_of_duplicated(): void
    {
        $existingFine = Fine::create([
            'borrowing_item_id' => $this->borrowingItem->id,
            'fine_type' => 'overdue',
            'fine_description' => 'Previous overdue fine',
            'fine_amount' => 4.00,
            'assessment_status' => 'not_required',
            'payment_status' => 'unpaid',
            'issued_at' => now(),
        ]);

        $updatedFine = $this->fineService->updateOverdueFine(
            $this->borrowingItem
        );

        $this->assertEquals($existingFine->id, $updatedFine->id);
        $this->assertEquals(10.00, (float) $updatedFine->fine_amount);

        $this->assertDatabaseCount('fines', 1);
    }

    public function test_paid_overdue_fine_is_not_changed(): void
    {
        $existingFine = Fine::create([
            'borrowing_item_id' => $this->borrowingItem->id,
            'fine_type' => 'overdue',
            'fine_description' => 'Paid overdue fine',
            'fine_amount' => 10.00,
            'assessment_status' => 'not_required',
            'payment_status' => 'paid',
            'issued_at' => now(),
        ]);

        $result = $this->fineService->updateOverdueFine(
            $this->borrowingItem
        );

        $this->assertEquals($existingFine->id, $result->id);
        $this->assertEquals(10.00, (float) $result->fine_amount);
        $this->assertEquals('paid', $result->payment_status);
    }

    public function test_damage_fine_is_created_after_module3_assessment(): void
    {
        DamageReport::create([
            'equipment_id' => $this->equipment->id,
            'reported_by' => $this->user->id,
            'borrowing_item_id' => $this->borrowingItem->id,
            'incident_type' => 'minor_damage',
            'description' => 'Test damage assessment',
            'assessment_amount' => 150.00,
            'assessed_by' => $this->user->id,
            'assessed_at' => now(),
            'report_date' => now(),
            'status' => 'assessed',
        ]);

        $fine = $this->fineService->updateDamageFine(
            $this->borrowingItem
        );

        $this->assertNotNull($fine);
        $this->assertEquals('damage', $fine->fine_type);
        $this->assertEquals('assessed', $fine->assessment_status);
        $this->assertEquals('unpaid', $fine->payment_status);
        $this->assertEquals(150.00, (float) $fine->fine_amount);
    }

    public function test_existing_damage_fine_is_updated_instead_of_duplicated(): void
    {
        DamageReport::create([
            'equipment_id' => $this->equipment->id,
            'reported_by' => $this->user->id,
            'borrowing_item_id' => $this->borrowingItem->id,
            'incident_type' => 'major_damage',
            'description' => 'Test major damage',
            'assessment_amount' => 200.00,
            'assessed_by' => $this->user->id,
            'assessed_at' => now(),
            'report_date' => now(),
            'status' => 'assessed',
        ]);

        $existingFine = Fine::create([
            'borrowing_item_id' => $this->borrowingItem->id,
            'fine_type' => 'damage',
            'fine_description' => 'Previous damage fine',
            'fine_amount' => 100.00,
            'assessment_status' => 'assessed',
            'payment_status' => 'unpaid',
            'issued_at' => now(),
        ]);

        $updatedFine = $this->fineService->updateDamageFine(
            $this->borrowingItem
        );

        $this->assertEquals($existingFine->id, $updatedFine->id);
        $this->assertEquals(200.00, (float) $updatedFine->fine_amount);

        $this->assertDatabaseCount('fines', 1);
    }
}

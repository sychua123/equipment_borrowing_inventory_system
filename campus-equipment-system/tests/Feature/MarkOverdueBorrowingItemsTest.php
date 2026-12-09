<?php

namespace Tests\Feature;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MarkOverdueBorrowingItemsTest extends TestCase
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

        $suffix = uniqid();

        $this->admin = $this->createUser('admin');
        $this->borrower = $this->createUser('student');

        $category = Category::create([
            'category_name' => 'Overdue Test Category ' . $suffix,
            'description' => 'Category for overdue testing.',
        ]);

        $location = Location::create([
            'location_name' => 'Overdue Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'R01',
            'description' => 'Location for overdue testing.',
        ]);

        $this->equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'OVERDUE-' . $suffix,
            'equipment_name' => 'Overdue Test Laptop',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        $this->borrowingRequest = BorrowingRequest::create([
            'user_id' => $this->borrower->id,
            'approved_by' => $this->admin->id,
            'request_date' => now(),
            'requested_borrow_date' => today(),
            'approved_at' => now(),
            'status' => 'issued',
        ]);

        $this->borrowingItem = BorrowingItem::create([
            'borrowing_request_id' => $this->borrowingRequest->id,
            'equipment_id' => $this->equipment->id,
            'issued_by' => $this->admin->id,
            'borrow_date' => now()->subDays(7),
            'expected_return_date' => today()->subDay(),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);
    }

    /**
     * Test 1: Issued items past their expected return date
     * are automatically marked as overdue.
     */
    public function test_issued_item_past_return_date_is_marked_overdue(): void
    {
        Artisan::call('app:mark-overdue-borrowing-items');

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'overdue',
        ]);
    }

    /**
     * Test 2: Items due today remain issued.
     */
    public function test_item_due_today_remains_issued(): void
    {
        $this->borrowingItem->update([
            'expected_return_date' => today(),
        ]);

        Artisan::call('app:mark-overdue-borrowing-items');

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'issued',
        ]);
    }

    /**
     * Test 3: Returned items are not marked as overdue.
     */
    public function test_returned_item_is_not_marked_overdue(): void
    {
        $this->borrowingItem->update([
            'expected_return_date' => today()->subDay(),
            'actual_return_date' => now(),
            'status' => 'returned',
        ]);

        Artisan::call('app:mark-overdue-borrowing-items');

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'returned',
        ]);
    }

    /**
     * Test 4: Already-overdue items remain overdue.
     */
    public function test_already_overdue_item_remains_overdue(): void
    {
        $this->borrowingItem->update([
            'expected_return_date' => today()->subDay(),
            'status' => 'overdue',
        ]);

        Artisan::call('app:mark-overdue-borrowing-items');

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'overdue',
        ]);
    }

    /**
     * Test 5: The command can run repeatedly without errors.
     */
    public function test_command_can_run_multiple_times(): void
    {
        $firstExitCode = Artisan::call('app:mark-overdue-borrowing-items');
        $secondExitCode = Artisan::call('app:mark-overdue-borrowing-items');

        $this->assertSame(0, $firstExitCode);
        $this->assertSame(0, $secondExitCode);

        $this->assertDatabaseHas('borrowing_items', [
            'id' => $this->borrowingItem->id,
            'status' => 'overdue',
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
}

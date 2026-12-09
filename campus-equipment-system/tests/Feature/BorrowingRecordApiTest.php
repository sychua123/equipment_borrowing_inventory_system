<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\Equipment;
use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class BorrowingRecordApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $apiKey = 'local-dev-key';

    // Original test 1
    public function test_borrowing_records_api_returns_ifa_success_response(): void
    {
        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->getJson('/api/m2/borrowing-records?from=2026-12-01&to=2026-12-31');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'requestID',
                'timeStamp',
                'data',
            ])
            ->assertJson([
                'status' => 'S',
            ]);
    }

    // Original test 2
    public function test_overdue_records_api_returns_ifa_success_response(): void
    {
        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->getJson('/api/m2/overdue-records');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'requestID',
                'timeStamp',
                'data',
            ])
            ->assertJson([
                'status' => 'S',
            ]);
    }

    // Original test 3
    public function test_borrowing_records_api_rejects_invalid_api_key(): void
    {
        $response = $this->withHeader('X-API-KEY', 'wrong-key')
            ->getJson('/api/m2/borrowing-records?from=2026-12-01&to=2026-12-31');

        $response->assertUnauthorized()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid or missing API key.',
            ]);
    }

    // Original test 4
    public function test_overdue_records_api_rejects_missing_api_key(): void
    {
        $response = $this->getJson('/api/m2/overdue-records');

        $response->assertUnauthorized()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid or missing API key.',
            ]);
    }

    // Original test 5
    public function test_borrowing_records_api_rejects_invalid_date_range(): void
    {
        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->getJson('/api/m2/borrowing-records?from=2026-12-31&to=2026-12-01');

        $response->assertUnprocessable();
    }

    // New test 6: Date-range filtering and returned record details
    public function test_borrowing_records_api_filters_records_by_date_range(): void
    {
        $insideStart = $this->createBorrowingItem(
            '2026-12-01 00:00:00',
            '2026-12-20',
            'issued'
        );

        $insideEnd = $this->createBorrowingItem(
            '2026-12-10 23:59:00',
            '2026-12-20',
            'issued'
        );

        $outsideBefore = $this->createBorrowingItem(
            '2026-11-30 23:59:00',
            '2026-12-20',
            'issued'
        );

        $outsideAfter = $this->createBorrowingItem(
            '2026-12-11 00:00:00',
            '2026-12-20',
            'issued'
        );

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->getJson('/api/m2/borrowing-records?from=2026-12-01&to=2026-12-10');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonFragment([
                'equipmentID' => $insideStart->equipment_id,
                'borrowerName' => $insideStart->borrowingRequest->user->name,
            ])
            ->assertJsonFragment([
                'equipmentID' => $insideEnd->equipment_id,
            ]);

        $returnedIds = collect($response->json('data'))
            ->pluck('equipmentID')
            ->all();

        $this->assertContains($insideStart->equipment_id, $returnedIds);
        $this->assertContains($insideEnd->equipment_id, $returnedIds);
        $this->assertNotContains($outsideBefore->equipment_id, $returnedIds);
        $this->assertNotContains($outsideAfter->equipment_id, $returnedIds);
    }

    // New test 7: Calculate overdue days for each item
    public function test_overdue_records_api_calculates_overdue_days_correctly(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00'));

        try {
            $twoDaysLate = $this->createBorrowingItem(
                '2026-12-01 09:00:00',
                '2026-12-05',
                'issued'
            );

            $oneDayLate = $this->createBorrowingItem(
                '2026-12-02 09:00:00',
                '2026-12-06',
                'overdue'
            );

            $response = $this->withHeader('X-API-KEY', $this->apiKey)
                ->getJson('/api/m2/overdue-records');

            $response->assertOk()
                ->assertJsonFragment([
                    'equipmentID' => $twoDaysLate->equipment_id,
                    'daysOverdue' => 2,
                    'status' => 'overdue',
                ])
                ->assertJsonFragment([
                    'equipmentID' => $oneDayLate->equipment_id,
                    'daysOverdue' => 1,
                    'status' => 'overdue',
                ]);
        } finally {
            Carbon::setTestNow();
        }
    }

    // New test 8: Exclude returned and not-yet-overdue items
    public function test_overdue_records_api_excludes_returned_and_not_yet_overdue_items(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 12:00:00'));

        try {
            $overdueItem = $this->createBorrowingItem(
                '2026-12-01 09:00:00',
                '2026-12-05',
                'issued'
            );

            $dueTodayItem = $this->createBorrowingItem(
                '2026-12-02 09:00:00',
                '2026-12-07',
                'issued'
            );

            $futureItem = $this->createBorrowingItem(
                '2026-12-03 09:00:00',
                '2026-12-10',
                'issued'
            );

            $returnedItem = $this->createBorrowingItem(
                '2026-12-01 09:00:00',
                '2026-12-05',
                'returned',
                '2026-12-06 15:00:00'
            );

            $response = $this->withHeader('X-API-KEY', $this->apiKey)
                ->getJson('/api/m2/overdue-records');

            $response->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonFragment([
                    'equipmentID' => $overdueItem->equipment_id,
                    'daysOverdue' => 2,
                ]);

            $returnedIds = collect($response->json('data'))
                ->pluck('equipmentID')
                ->all();

            $this->assertNotContains($dueTodayItem->equipment_id, $returnedIds);
            $this->assertNotContains($futureItem->equipment_id, $returnedIds);
            $this->assertNotContains($returnedItem->equipment_id, $returnedIds);
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * Helper: create a complete borrowing item and its related records.
     */
    private function createBorrowingItem(
        string $borrowDate,
        string $expectedReturnDate,
        string $status,
        ?string $actualReturnDate = null
    ): BorrowingItem {
        $suffix = Str::lower(Str::random(8));

        // Create borrower
        $user = User::factory()->create([
            'name' => 'Test Borrower ' . $suffix,
        ]);

        // Role is not included in User fillable
        $user->role = 'student';
        $user->save();

        // Create equipment category
        $category = Category::create([
            'category_name' => 'Test Category ' . $suffix,
            'description' => 'Category created for API testing.',
        ]);

        // Create equipment location
        $location = Location::create([
            'location_name' => 'Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Location created for API testing.',
        ]);

        // Create equipment
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'TEST-' . $suffix,
            'equipment_name' => 'Test Equipment ' . $suffix,
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        // Create borrowing request
        $borrowingRequest = BorrowingRequest::create([
            'user_id' => $user->id,
            'request_date' => Carbon::parse($borrowDate),
            'status' => $status === 'returned' ? 'returned' : 'issued',
        ]);

        // Create borrowing item
        return BorrowingItem::create([
            'borrowing_request_id' => $borrowingRequest->id,
            'equipment_id' => $equipment->id,
            'borrow_date' => Carbon::parse($borrowDate),
            'expected_return_date' => Carbon::parse($expectedReturnDate),
            'actual_return_date' => $actualReturnDate
                ? Carbon::parse($actualReturnDate)
                : null,
            'status' => $status,
        ]);
    }
}

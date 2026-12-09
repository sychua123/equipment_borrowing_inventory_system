<?php

namespace Tests\Feature;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class DamageReportApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $apiKey = 'local-dev-key';

    private User $admin;
    private User $borrower;
    private Equipment $equipment;
    private BorrowingItem $borrowingItem;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = $this->createUser('admin');
        $this->borrower = $this->createUser('student');

        $suffix = Str::lower(Str::random(8));

        $category = Category::create([
            'category_name' => 'Damage API Category ' . $suffix,
            'description' => 'Category for damage API testing.',
        ]);

        $location = Location::create([
            'location_name' => 'Damage API Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'D01',
            'description' => 'Location for damage API testing.',
        ]);

        $this->equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'DAMAGE-' . $suffix,
            'equipment_name' => 'Damage API Test Laptop',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        $borrowingRequest = BorrowingRequest::create([
            'user_id' => $this->borrower->id,
            'approved_by' => $this->admin->id,
            'request_date' => now(),
            'requested_borrow_date' => today(),
            'approved_at' => now(),
            'status' => 'issued',
        ]);

        $this->borrowingItem = BorrowingItem::create([
            'borrowing_request_id' => $borrowingRequest->id,
            'equipment_id' => $this->equipment->id,
            'issued_by' => $this->admin->id,
            'borrow_date' => now(),
            'expected_return_date' => today()->addDays(7),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);
    }

    /**
     * Test 1: Module 3 successfully receives and saves a damage report.
     */
    public function test_damage_report_api_creates_damage_report(): void
    {
        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', $this->validPayload());

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'requestID',
                'timeStamp',
                'data' => [
                    'reportID',
                    'equipmentID',
                    'borrowingItemID',
                    'incidentType',
                    'status',
                    'message',
                ],
            ])
            ->assertJson([
                'status' => 'S',
                'data' => [
                    'equipmentID' => $this->equipment->id,
                    'borrowingItemID' => $this->borrowingItem->id,
                    'incidentType' => 'minor_damage',
                    'status' => 'reported',
                    'message' => 'Damage report created successfully.',
                ],
            ]);

        $this->assertDatabaseHas('damage_reports', [
            'equipment_id' => $this->equipment->id,
            'reported_by' => $this->admin->id,
            'borrowing_item_id' => $this->borrowingItem->id,
            'incident_type' => 'minor_damage',
            'status' => 'reported',
        ]);
    }

    /**
     * Test 2: Repeated requests do not create duplicate damage reports.
     */
    public function test_damage_report_api_prevents_duplicate_reports(): void
    {
        $payload = $this->validPayload();

        $firstResponse = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', $payload);

        $firstResponse->assertOk()
            ->assertJson([
                'status' => 'S',
                'data' => [
                    'message' => 'Damage report created successfully.',
                ],
            ]);

        $secondResponse = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', $payload);

        $secondResponse->assertOk()
            ->assertJson([
                'status' => 'S',
                'data' => [
                    'message' => 'An existing damage report was returned.',
                ],
            ]);

        $this->assertSame(
            1,
            DamageReport::query()
                ->where('borrowing_item_id', $this->borrowingItem->id)
                ->count()
        );
    }

    /**
     * Test 3: Reject unsupported incident types.
     */
    public function test_damage_report_api_rejects_invalid_incident_type(): void
    {
        $payload = $this->validPayload();
        $payload['data']['incidentType'] = 'good';

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', $payload);

        $response->assertUnprocessable()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid damage report request.',
            ]);

        $this->assertDatabaseMissing('damage_reports', [
            'borrowing_item_id' => $this->borrowingItem->id,
        ]);
    }

    /**
     * Test 4: Reject a borrowing item linked to different equipment.
     */
    public function test_damage_report_api_rejects_mismatched_equipment(): void
    {
        $payload = $this->validPayload();

        $payload['data']['equipmentID'] = $this->equipment->id + 999;

        // Create a real equipment record for the mismatched ID.
        $otherEquipment = Equipment::create([
            'category_id' => $this->equipment->category_id,
            'location_id' => $this->equipment->location_id,
            'asset_tag' => 'OTHER-' . Str::lower(Str::random(8)),
            'equipment_name' => 'Different Test Equipment',
            'equipment_condition' => 'good',
            'status' => 'available',
        ]);

        $payload['data']['equipmentID'] = $otherEquipment->id;

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', $payload);

        $response->assertUnprocessable()
            ->assertJson([
                'status' => 'F',
                'message' => 'The borrowing item does not belong to the specified equipment.',
            ]);

        $this->assertDatabaseMissing('damage_reports', [
            'borrowing_item_id' => $this->borrowingItem->id,
        ]);
    }

    /**
     * Test 5: Reject requests with missing required fields.
     */
    public function test_damage_report_api_rejects_missing_required_fields(): void
    {
        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->postJson('/api/m3/damage-reports', [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [],
            ]);

        $response->assertUnprocessable()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid damage report request.',
            ]);

        $this->assertDatabaseMissing('damage_reports', [
            'borrowing_item_id' => $this->borrowingItem->id,
        ]);
    }

    /**
     * Test 6: Reject requests with an invalid API key.
     */
    public function test_damage_report_api_rejects_invalid_api_key(): void
    {
        $response = $this->withHeader('X-API-KEY', 'wrong-key')
            ->postJson('/api/m3/damage-reports', $this->validPayload());

        $response->assertUnauthorized()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid or missing API key.',
            ]);

        $this->assertDatabaseMissing('damage_reports', [
            'borrowing_item_id' => $this->borrowingItem->id,
        ]);
    }

    /**
     * Build a valid damage-report API request.
     */
    private function validPayload(): array
    {
        return [
            'requestID' => (string) Str::uuid(),
            'timeStamp' => now()->format('Y-m-d H:i:s'),
            'data' => [
                'equipmentID' => $this->equipment->id,
                'borrowingItemID' => $this->borrowingItem->id,
                'reportedBy' => $this->admin->id,
                'incidentType' => 'minor_damage',
                'description' => 'The equipment casing has visible minor damage.',
                'evidenceUrl' => null,
            ],
        ];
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

<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Location;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class EquipmentStatusApiTest extends TestCase
{
    use DatabaseTransactions;

    private string $apiKey = 'local-dev-key';

    /**
     * Test 1: Successfully update available equipment to borrowed.
     */
    public function test_equipment_status_api_updates_available_equipment(): void
    {
        $equipment = $this->createEquipment('available');

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->patchJson("/api/m1/equipment/{$equipment->id}/status", [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'status' => 'borrowed',
                    'remarks' => 'Equipment issued to borrower.',
                ],
            ]);

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'requestID',
                'timeStamp',
                'data' => [
                    'equipmentID',
                    'assetTag',
                    'equipmentName',
                    'previousStatus',
                    'currentStatus',
                    'updatedAt',
                ],
            ])
            ->assertJson([
                'status' => 'S',
                'data' => [
                    'equipmentID' => $equipment->id,
                    'previousStatus' => 'available',
                    'currentStatus' => 'borrowed',
                ],
            ]);

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'borrowed',
        ]);
    }

    /**
     * Test 2: Reject duplicate issuance.
     */
    public function test_equipment_status_api_rejects_already_borrowed_equipment(): void
    {
        $equipment = $this->createEquipment('borrowed');

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->patchJson("/api/m1/equipment/{$equipment->id}/status", [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'status' => 'borrowed',
                    'remarks' => 'Duplicate issuance attempt.',
                ],
            ]);

        $response->assertStatus(409)
            ->assertJson([
                'status' => 'F',
                'message' => 'Equipment cannot be issued because it is not currently available.',
                'errors' => [
                    'currentStatus' => ['borrowed'],
                ],
            ]);
    }

    /**
     * Test 3: Return 404 when equipment does not exist.
     */
    public function test_equipment_status_api_returns_404_for_nonexistent_equipment(): void
    {
        $nonexistentId = ((int) Equipment::max('id')) + 1000;

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->patchJson("/api/m1/equipment/{$nonexistentId}/status", [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'status' => 'borrowed',
                ],
            ]);

        $response->assertNotFound()
            ->assertJson([
                'status' => 'F',
                'message' => 'Equipment record not found.',
            ]);
    }

    /**
     * Test 4: Reject unsupported equipment status.
     */
    public function test_equipment_status_api_rejects_invalid_status(): void
    {
        $equipment = $this->createEquipment('available');

        $response = $this->withHeader('X-API-KEY', $this->apiKey)
            ->patchJson("/api/m1/equipment/{$equipment->id}/status", [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'status' => 'lost',
                ],
            ]);

        $response->assertUnprocessable()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid equipment status update request.',
            ]);

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'available',
        ]);
    }

    /**
     * Test 5: Reject requests with an invalid API key.
     */
    public function test_equipment_status_api_rejects_invalid_api_key(): void
    {
        $equipment = $this->createEquipment('available');

        $response = $this->withHeader('X-API-KEY', 'wrong-key')
            ->patchJson("/api/m1/equipment/{$equipment->id}/status", [
                'requestID' => (string) Str::uuid(),
                'timeStamp' => now()->format('Y-m-d H:i:s'),
                'data' => [
                    'status' => 'borrowed',
                ],
            ]);

        $response->assertUnauthorized()
            ->assertJson([
                'status' => 'F',
                'message' => 'Invalid or missing API key.',
            ]);

        $this->assertDatabaseHas('equipment', [
            'id' => $equipment->id,
            'status' => 'available',
        ]);
    }

    /**
     * Helper: create equipment for API testing.
     */
    private function createEquipment(string $status): Equipment
    {
        $suffix = Str::lower(Str::random(8));

        $category = Category::create([
            'category_name' => 'API Test Category ' . $suffix,
            'description' => 'Category created for equipment status API testing.',
        ]);

        $location = Location::create([
            'location_name' => 'API Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Location created for equipment status API testing.',
        ]);

        return Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'API-' . $suffix,
            'equipment_name' => 'API Test Equipment ' . $suffix,
            'equipment_condition' => 'good',
            'status' => $status,
        ]);
    }
}

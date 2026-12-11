<?php

namespace Tests\Feature;

use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\RepairRecord;
use App\Models\User;
use App\Services\Maintenance\MaintenanceFactory;
use App\Services\Maintenance\MaintenanceService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\TestCase;

class MaintenanceTemplateTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected int $equipmentId;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(function ($request) {
            $path = parse_url($request->url(), PHP_URL_PATH);

            preg_match(
                '~/equipment/(\d+)/status$~',
                $path,
                $matches
            );

            $equipmentId = (int) ($matches[1] ?? 0);

            $payload = $request->data();

            return Http::response([
                'status' => 'S',
                'message' => 'Equipment status updated successfully.',
                'data' => [
                    'equipmentID' => $equipmentId,
                    'currentStatus' => $payload['data']['status'] ?? null,
                ],
            ], 200);
        });

        // Create an admin user.
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        // Create a category.
        $categoryId = DB::table('categories')->insertGetId([
            'category_name' => 'Test Equipment',
            'description' => 'Category for maintenance tests',
        ]);

        // Create a location.
        $locationId = DB::table('locations')->insertGetId([
            'location_name' => 'Testing Laboratory',
            'building' => 'Block A',
            'room_number' => 'A101',
        ]);

        // Create equipment.
        $this->equipmentId = DB::table('equipment')->insertGetId([
            'category_id' => $categoryId,
            'location_id' => $locationId,
            'asset_tag' => 'TEST-' . uniqid(),
            'equipment_name' => 'Test Projector',
            'equipment_condition' => 'good',
            'status' => 'available',
        ]);
    }

    /**
     * Test that Admin can start maintenance.
     */
    public function test_admin_can_start_maintenance(): void
    {
        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'corrective',
            'maintenance_description' => 'Repair damaged projector',
            'status' => 'reported',
        ]);

        $result = app(MaintenanceService::class)
            ->startMaintenance($maintenanceRecord);

        $this->assertEquals('in_repair', $result->status);
        $this->assertNotNull($result->start_date);

        $this->assertDatabaseHas('maintenance_records', [
            'id' => $maintenanceRecord->id,
            'status' => 'in_repair',
        ]);
    }

    /**
     * Test that preventive maintenance completes successfully.
     */
    public function test_preventive_maintenance_completes_successfully(): void
    {
        $schedule = MaintenanceSchedule::create([
            'equipment_id' => $this->equipmentId,
            'created_by' => $this->admin->id,
            'schedule_name' => 'Projector Inspection',
            'description' => 'Inspect projector every six months',
            'interval_months' => 6,
            'last_maintenance_date' => null,
            'next_maintenance_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'maintenance_schedule_id' => $schedule->id,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'preventive',
            'maintenance_description' => 'Perform projector inspection',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        // Start maintenance first.
        $service->startMaintenance($maintenanceRecord);

        // Complete preventive maintenance.
        $result = $service->executeMaintenance(
            $maintenanceRecord,
            [
                'inspection_result' => 'Projector is functioning properly.',
            ],
            $this->admin->id
        );

        $this->assertEquals('repaired', $result->status);
        $this->assertNotNull($result->start_date);
        $this->assertNotNull($result->completion_date);

        $this->assertEquals(
            'Projector is functioning properly.',
            $result->remarks
        );

        $schedule->refresh();

        $this->assertNotNull($schedule->last_maintenance_date);

        $this->assertEquals(
            now()->addMonths(6)->toDateString(),
            $schedule->next_maintenance_date->toDateString()
        );
    }

    /**
     * Test that corrective maintenance creates a repair record.
     */
    public function test_corrective_maintenance_completes_successfully(): void
    {
        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'corrective',
            'maintenance_description' => 'Repair damaged projector',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        // Start maintenance first.
        $service->startMaintenance($maintenanceRecord);

        // Complete corrective maintenance.
        $result = $service->executeMaintenance(
            $maintenanceRecord,
            [
                'repair_description' => 'Replaced the damaged projector bulb.',
                'repair_cost' => 150.00,
                'repair_outcome' => 'successful',
                'remarks' => 'Projector is working normally.',
            ],
            $this->admin->id
        );

        $this->assertEquals('repaired', $result->status);
        $this->assertNotNull($result->start_date);
        $this->assertNotNull($result->completion_date);

        $this->assertDatabaseHas('repair_records', [
            'maintenance_record_id' => $maintenanceRecord->id,
            'performed_by' => $this->admin->id,
            'repair_description' => 'Replaced the damaged projector bulb.',
            'repair_cost' => 150.00,
            'repair_outcome' => 'successful',
        ]);

        $this->assertEquals(
            1,
            RepairRecord::where(
                'maintenance_record_id',
                $maintenanceRecord->id
            )->count()
        );
    }

    /**
     * Test that unsuccessful corrective maintenance
     * changes the status to cannot_repair.
     */
    public function test_corrective_maintenance_can_finish_unsuccessfully(): void
    {
        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'corrective',
            'maintenance_description' => 'Repair damaged projector',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        // Start maintenance first.
        $service->startMaintenance($maintenanceRecord);

        // Record unsuccessful repair.
        $result = $service->executeMaintenance(
            $maintenanceRecord,
            [
                'repair_description' => 'Attempted to repair the main circuit board.',
                'repair_cost' => 80.00,
                'repair_outcome' => 'unsuccessful',
            ],
            $this->admin->id
        );

        $this->assertEquals('cannot_repair', $result->status);

        $this->assertDatabaseHas('repair_records', [
            'maintenance_record_id' => $maintenanceRecord->id,
            'repair_outcome' => 'unsuccessful',
        ]);
    }

    /**
     * Test that an inactive preventive maintenance schedule
     * cannot be processed.
     */
    public function test_preventive_maintenance_rejects_inactive_schedule(): void
    {
        $schedule = MaintenanceSchedule::create([
            'equipment_id' => $this->equipmentId,
            'created_by' => $this->admin->id,
            'schedule_name' => 'Inactive Inspection',
            'description' => 'Inactive maintenance schedule',
            'interval_months' => 6,
            'next_maintenance_date' => now()->toDateString(),
            'status' => 'inactive',
        ]);

        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'maintenance_schedule_id' => $schedule->id,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'preventive',
            'maintenance_description' => 'Perform inspection',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        // Start maintenance.
        $service->startMaintenance($maintenanceRecord);

        try {
            // Attempt to complete maintenance.
            $service->executeMaintenance(
                $maintenanceRecord,
                [
                    'inspection_result' => 'Inspection completed.',
                ],
                $this->admin->id
            );

            $this->fail('Expected an exception for an inactive schedule.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString(
                'inactive',
                strtolower($exception->getMessage())
            );
        }

        // Failed completion should preserve in_repair status.
        $this->assertDatabaseHas('maintenance_records', [
            'id' => $maintenanceRecord->id,
            'status' => 'in_repair',
        ]);
    }

    /**
     * Test that maintenance cannot be executed twice.
     */
    public function test_maintenance_record_cannot_be_processed_twice(): void
    {
        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'corrective',
            'maintenance_description' => 'Repair damaged projector',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        $details = [
            'repair_description' => 'Replaced the damaged bulb.',
            'repair_cost' => 100.00,
            'repair_outcome' => 'successful',
        ];

        // Start maintenance.
        $service->startMaintenance($maintenanceRecord);

        // First execution should succeed.
        $service->executeMaintenance(
            $maintenanceRecord,
            $details,
            $this->admin->id
        );

        // Second execution should be rejected.
        try {
            $service->executeMaintenance(
                $maintenanceRecord,
                $details,
                $this->admin->id
            );

            $this->fail('Expected an exception when processing twice.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString(
                'must be started',
                strtolower($exception->getMessage())
            );
        }

        // Ensure no duplicate repair record was created.
        $this->assertEquals(
            1,
            RepairRecord::where(
                'maintenance_record_id',
                $maintenanceRecord->id
            )->count()
        );
    }

    /**
     * Test that missing corrective maintenance details
     * cause the transaction to roll back.
     */
    public function test_corrective_maintenance_rejects_missing_details(): void
    {
        $maintenanceRecord = MaintenanceRecord::create([
            'equipment_id' => $this->equipmentId,
            'requested_by' => $this->admin->id,
            'maintenance_type' => 'corrective',
            'maintenance_description' => 'Repair damaged projector',
            'status' => 'reported',
        ]);

        $service = app(MaintenanceService::class);

        // Start maintenance.
        $service->startMaintenance($maintenanceRecord);

        try {
            // Attempt completion without repair description.
            $service->executeMaintenance(
                $maintenanceRecord,
                [
                    'repair_cost' => 100.00,
                    'repair_outcome' => 'successful',
                ],
                $this->admin->id
            );

            $this->fail('Expected an exception for missing repair description.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString(
                'description',
                strtolower($exception->getMessage())
            );
        }

        // The previous start operation remains committed.
        $this->assertDatabaseHas('maintenance_records', [
            'id' => $maintenanceRecord->id,
            'status' => 'in_repair',
        ]);

        // No repair record should have been created.
        $this->assertDatabaseMissing('repair_records', [
            'maintenance_record_id' => $maintenanceRecord->id,
        ]);
    }

    /**
     * Test that the factory rejects an unsupported maintenance type.
     */
    public function test_factory_rejects_unsupported_maintenance_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        MaintenanceFactory::create('invalid_type');
    }
}

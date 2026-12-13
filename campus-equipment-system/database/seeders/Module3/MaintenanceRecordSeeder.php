<?php

namespace Database\Seeders\Module3;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\DamageReport;
use App\Models\MaintenanceRecord;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class MaintenanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        // 1. Corrective maintenance for the damaged laptop returned through Module 2.
        $request = BorrowingRequest::where('user_id', User::where('email', 'student@example.com')->value('id'))
            ->where('remarks', 'Demo request - damaged equipment returned.')
            ->firstOrFail();

        $item = BorrowingItem::where('borrowing_request_id', $request->id)
            ->where('equipment_id', 1)
            ->firstOrFail();

        $damageReport = DamageReport::where('borrowing_item_id', $item->id)
            ->firstOrFail();

        MaintenanceRecord::firstOrCreate(
            [
                'damage_report_id' => $damageReport->id,
                'maintenance_type' => 'corrective',
            ],
            [
                'equipment_id' => 1,
                'maintenance_schedule_id' => null,
                'requested_by' => $admin->id,
                'assigned_to' => $admin->id,
                'maintenance_description' => 'Repair minor scratches and inspect the laptop casing after equipment return.',
                'scheduled_date' => now()->subDays(2),
                'start_date' => now()->subDays(2),
                'completion_date' => now()->subDay(),
                'status' => 'repaired',
                'remarks' => 'Demo completed corrective maintenance record.',
                'equipment_sync_status' => 'synchronized',
                'equipment_synced_at' => now()->subDay(),
                'equipment_sync_error' => null,
                'damage_fine_sync_status' => 'synchronized',
                'damage_fine_synced_at' => now()->subDay(),
                'damage_fine_sync_error' => null,
            ]
        );

        // 2. Preventive maintenance for the digital oscilloscope.
        $schedule = MaintenanceSchedule::where('equipment_id', 13)
            ->where('schedule_name', 'Oscilloscope Preventive Maintenance')
            ->firstOrFail();

        MaintenanceRecord::firstOrCreate(
            [
                'maintenance_schedule_id' => $schedule->id,
                'maintenance_type' => 'preventive',
            ],
            [
                'equipment_id' => 13,
                'damage_report_id' => null,
                'requested_by' => $admin->id,
                'assigned_to' => $admin->id,
                'maintenance_description' => 'Perform scheduled oscilloscope inspection and calibration.',
                'scheduled_date' => now()->addDays(3),
                'start_date' => null,
                'completion_date' => null,
                'status' => 'reported',
                'remarks' => 'Demo preventive maintenance awaiting processing.',
                'equipment_sync_status' => 'not_required',
                'equipment_sync_error' => null,
                'equipment_synced_at' => null,
                'damage_fine_sync_status' => null,
                'damage_fine_sync_error' => null,
                'damage_fine_synced_at' => null,
            ]
        );

        // 3. Corrective maintenance for a manually created damage report.
        $manualReport = DamageReport::where('equipment_id', 8)
            ->whereNull('borrowing_item_id')
            ->where('description', 'Projector displays intermittent image flickering during classroom operation.')
            ->firstOrFail();

        MaintenanceRecord::firstOrCreate(
            [
                'damage_report_id' => $manualReport->id,
                'maintenance_type' => 'corrective',
            ],
            [
                'equipment_id' => 8,
                'maintenance_schedule_id' => null,
                'requested_by' => $admin->id,
                'assigned_to' => $admin->id,
                'maintenance_description' => 'Inspect projector display flickering and identify the faulty component.',
                'scheduled_date' => now()->subDay(),
                'start_date' => now(),
                'completion_date' => null,
                'status' => 'in_repair',
                'remarks' => 'Demo corrective maintenance currently in progress.',
                'equipment_sync_status' => 'not_required',
                'equipment_sync_error' => null,
                'equipment_synced_at' => null,
                'damage_fine_sync_status' => null,
                'damage_fine_sync_error' => null,
                'damage_fine_synced_at' => null,
            ]
        );

        $this->command->info('Module 3 maintenance record demo data seeded successfully.');
    }
}

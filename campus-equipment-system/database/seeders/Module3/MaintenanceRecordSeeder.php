<?php

namespace Database\Seeders\Module3;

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

        // Original Module 2 borrowing-related corrective maintenance.
        $request = \App\Models\BorrowingRequest::where(
            'user_id',
            User::where('email', 'student@example.com')->value('id')
        )
            ->where('remarks', 'Demo request - damaged equipment returned.')
            ->firstOrFail();

        $item = \App\Models\BorrowingItem::where('borrowing_request_id', $request->id)
            ->where('equipment_id', 1)
            ->firstOrFail();

        $borrowingReport = DamageReport::where('borrowing_item_id', $item->id)
            ->firstOrFail();

        MaintenanceRecord::updateOrCreate(
            [
                'damage_report_id' => $borrowingReport->id,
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

        // Original preventive maintenance example.
        $schedule = MaintenanceSchedule::where('equipment_id', 13)
            ->where('schedule_name', 'Oscilloscope Preventive Maintenance')
            ->firstOrFail();

        MaintenanceRecord::updateOrCreate(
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

        // Original manually created projector damage report.
        $manualReport = DamageReport::where('equipment_id', 8)
            ->whereNull('borrowing_item_id')
            ->where('description', 'Projector displays intermittent image flickering during classroom operation.')
            ->firstOrFail();

        MaintenanceRecord::updateOrCreate(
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

        // Additional corrective maintenance records.
        $correctiveRecords = [
            [
                'equipment_id' => 4,
                'report_description' => 'Laptop keyboard has several unresponsive keys during laboratory usage.',
                'maintenance_description' => 'Inspect laptop keyboard and identify the cause of unresponsive keys.',
                'scheduled_days' => -1,
                'start_days' => null,
                'completion_days' => null,
                'status' => 'reported',
                'remarks' => 'Waiting for administrator to begin inspection.',
            ],
            [
                'equipment_id' => 5,
                'report_description' => 'Laptop battery drains unusually quickly and requires inspection.',
                'maintenance_description' => 'Test laptop battery health and inspect charging performance.',
                'scheduled_days' => -3,
                'start_days' => null,
                'completion_days' => null,
                'status' => 'reported',
                'remarks' => 'Awaiting assessment and maintenance approval.',
            ],
            [
                'equipment_id' => 6,
                'report_description' => 'Projector HDMI port is loose and the display connection is unstable.',
                'maintenance_description' => 'Repair projector HDMI connection and test display output.',
                'scheduled_days' => -8,
                'start_days' => -5,
                'completion_days' => null,
                'status' => 'in_repair',
                'remarks' => 'Replacement HDMI connector is being installed.',
            ],
            [
                'equipment_id' => 7,
                'report_description' => 'Projector remote control is damaged and several buttons are not functioning.',
                'maintenance_description' => 'Replace damaged projector remote control and test its functions.',
                'scheduled_days' => -14,
                'start_days' => -12,
                'completion_days' => -10,
                'status' => 'repaired',
                'remarks' => 'Remote control replaced and tested successfully.',
            ],
            [
                'equipment_id' => 10,
                'report_description' => 'Camera lens has focusing problems and produces blurry images.',
                'maintenance_description' => 'Inspect camera autofocus mechanism and assess lens repair feasibility.',
                'scheduled_days' => -28,
                'start_days' => -25,
                'completion_days' => -20,
                'status' => 'cannot_repair',
                'remarks' => 'Lens mechanism is beyond economical repair.',
            ],
            [
                'equipment_id' => 12,
                'report_description' => 'Projector fan produces unusual noise during operation.',
                'maintenance_description' => 'Inspect projector cooling fan and clean ventilation system.',
                'scheduled_days' => -2,
                'start_days' => null,
                'completion_days' => null,
                'status' => 'cancelled',
                'remarks' => 'Maintenance cancelled because the report was withdrawn.',
            ],
        ];

        foreach ($correctiveRecords as $data) {
            $report = DamageReport::where('equipment_id', $data['equipment_id'])
                ->where('description', $data['report_description'])
                ->firstOrFail();

            $startDate = $data['start_days'] !== null
                ? now()->addDays($data['start_days'])
                : null;

            $completionDate = $data['completion_days'] !== null
                ? now()->addDays($data['completion_days'])
                : null;

            MaintenanceRecord::updateOrCreate(
                [
                    'damage_report_id' => $report->id,
                    'maintenance_type' => 'corrective',
                ],
                [
                    'equipment_id' => $data['equipment_id'],
                    'maintenance_schedule_id' => null,
                    'requested_by' => $admin->id,
                    'assigned_to' => $admin->id,
                    'maintenance_description' => $data['maintenance_description'],
                    'scheduled_date' => now()->addDays($data['scheduled_days']),
                    'start_date' => $startDate,
                    'completion_date' => $completionDate,
                    'status' => $data['status'],
                    'remarks' => $data['remarks'],
                    'equipment_sync_status' => 'not_required',
                    'equipment_sync_error' => null,
                    'equipment_synced_at' => null,
                    'damage_fine_sync_status' => null,
                    'damage_fine_sync_error' => null,
                    'damage_fine_synced_at' => null,
                ]
            );
        }

        // Additional preventive maintenance records.
        $preventiveRecords = [
            [
                'equipment_id' => 14,
                'schedule_name' => 'Multimeter Preventive Maintenance',
                'description' => 'Inspect multimeter probes, verify electrical accuracy and test measurement functions.',
                'days' => 7,
                'status' => 'reported',
                'remarks' => 'Upcoming preventive maintenance.',
            ],
            [
                'equipment_id' => 15,
                'schedule_name' => 'Function Generator Preventive Maintenance',
                'description' => 'Inspect function generator connectors and verify signal output accuracy.',
                'days' => 30,
                'status' => 'reported',
                'remarks' => 'Preventive maintenance scheduled for the coming month.',
            ],
        ];

        foreach ($preventiveRecords as $data) {
            $schedule = MaintenanceSchedule::where('equipment_id', $data['equipment_id'])
                ->where('schedule_name', $data['schedule_name'])
                ->firstOrFail();

            MaintenanceRecord::updateOrCreate(
                [
                    'maintenance_schedule_id' => $schedule->id,
                    'maintenance_type' => 'preventive',
                ],
                [
                    'equipment_id' => $data['equipment_id'],
                    'damage_report_id' => null,
                    'requested_by' => $admin->id,
                    'assigned_to' => $admin->id,
                    'maintenance_description' => $data['description'],
                    'scheduled_date' => now()->addDays($data['days']),
                    'start_date' => null,
                    'completion_date' => null,
                    'status' => $data['status'],
                    'remarks' => $data['remarks'],
                    'equipment_sync_status' => 'not_required',
                    'equipment_sync_error' => null,
                    'equipment_synced_at' => null,
                    'damage_fine_sync_status' => null,
                    'damage_fine_sync_error' => null,
                    'damage_fine_synced_at' => null,
                ]
            );
        }

        $this->command->info('Module 3 maintenance record demo data seeded successfully.');
    }
}
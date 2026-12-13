<?php

namespace Database\Seeders\Module3;

use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;

class MaintenanceScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $schedules = [
            [
                'equipment_id' => 13,
                'schedule_name' => 'Oscilloscope Preventive Maintenance',
                'description' => 'Regular inspection, calibration and performance testing of the digital oscilloscope.',
                'interval_months' => 6,
                'last_maintenance_date' => now()->subMonths(3)->toDateString(),
                'next_maintenance_date' => now()->addMonths(3)->toDateString(),
                'status' => 'active',
            ],
            [
                'equipment_id' => 14,
                'schedule_name' => 'Multimeter Preventive Maintenance',
                'description' => 'Inspect probes, test electrical accuracy and verify measurement performance.',
                'interval_months' => 6,
                'last_maintenance_date' => now()->subMonths(5)->toDateString(),
                'next_maintenance_date' => now()->addMonths(1)->toDateString(),
                'status' => 'active',
            ],
            [
                'equipment_id' => 15,
                'schedule_name' => 'Function Generator Preventive Maintenance',
                'description' => 'Inspect connectors, test output signals and verify frequency accuracy.',
                'interval_months' => 12,
                'last_maintenance_date' => now()->subMonths(8)->toDateString(),
                'next_maintenance_date' => now()->addMonths(4)->toDateString(),
                'status' => 'active',
            ],
        ];

        foreach ($schedules as $data) {
            MaintenanceSchedule::firstOrCreate(
                [
                    'equipment_id' => $data['equipment_id'],
                    'schedule_name' => $data['schedule_name'],
                ],
                [
                    'created_by' => $admin->id,
                    'description' => $data['description'],
                    'interval_months' => $data['interval_months'],
                    'last_maintenance_date' => $data['last_maintenance_date'],
                    'next_maintenance_date' => $data['next_maintenance_date'],
                    'status' => $data['status'],
                ]
            );
        }

        $this->command->info('Module 3 maintenance schedule demo data seeded successfully.');
    }
}

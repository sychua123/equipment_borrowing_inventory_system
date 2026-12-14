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
                'last_days_ago' => 120,
                'next_days' => -15,
                'status' => 'active',
            ],
            [
                'equipment_id' => 14,
                'schedule_name' => 'Multimeter Preventive Maintenance',
                'description' => 'Inspect probes, test electrical accuracy and verify measurement performance.',
                'interval_months' => 6,
                'last_days_ago' => 150,
                'next_days' => 7,
                'status' => 'active',
            ],
            [
                'equipment_id' => 15,
                'schedule_name' => 'Function Generator Preventive Maintenance',
                'description' => 'Inspect connectors, test output signals and verify frequency accuracy.',
                'interval_months' => 12,
                'last_days_ago' => 240,
                'next_days' => 30,
                'status' => 'active',
            ],
            [
                'equipment_id' => 5,
                'schedule_name' => 'Laptop Hardware Inspection',
                'description' => 'Inspect laptop keyboard, battery health, cooling fan and external ports.',
                'interval_months' => 6,
                'last_days_ago' => 200,
                'next_days' => -30,
                'status' => 'active',
            ],
            [
                'equipment_id' => 6,
                'schedule_name' => 'Projector Lens and Display Inspection',
                'description' => 'Clean projector lens and inspect image quality, brightness and HDMI connections.',
                'interval_months' => 3,
                'last_days_ago' => 70,
                'next_days' => -5,
                'status' => 'active',
            ],
            [
                'equipment_id' => 7,
                'schedule_name' => 'Classroom Projector Maintenance',
                'description' => 'Inspect projector filters, cooling system and remote control functionality.',
                'interval_months' => 6,
                'last_days_ago' => 150,
                'next_days' => 14,
                'status' => 'active',
            ],
            [
                'equipment_id' => 10,
                'schedule_name' => 'Camera Sensor and Lens Inspection',
                'description' => 'Inspect camera sensor, lens condition, autofocus and image quality.',
                'interval_months' => 6,
                'last_days_ago' => 90,
                'next_days' => 60,
                'status' => 'active',
            ],
            [
                'equipment_id' => 12,
                'schedule_name' => 'Projector Cooling System Inspection',
                'description' => 'Inspect cooling fan, ventilation openings and operating temperature.',
                'interval_months' => 3,
                'last_days_ago' => 60,
                'next_days' => 30,
                'status' => 'active',
            ],
            [
                'equipment_id' => 17,
                'schedule_name' => 'Portable Speaker Performance Inspection',
                'description' => 'Test speaker output, battery performance and wireless connectivity.',
                'interval_months' => 6,
                'last_days_ago' => 180,
                'next_days' => 90,
                'status' => 'active',
            ],
            [
                'equipment_id' => 9,
                'schedule_name' => 'Retired Projector Maintenance Schedule',
                'description' => 'Inactive maintenance schedule retained for historical record purposes.',
                'interval_months' => 12,
                'last_days_ago' => 365,
                'next_days' => -60,
                'status' => 'inactive',
            ],
        ];

        foreach ($schedules as $data) {
            MaintenanceSchedule::updateOrCreate(
                [
                    'equipment_id' => $data['equipment_id'],
                    'schedule_name' => $data['schedule_name'],
                ],
                [
                    'created_by' => $admin->id,
                    'description' => $data['description'],
                    'interval_months' => $data['interval_months'],
                    'last_maintenance_date' => now()
                        ->subDays($data['last_days_ago'])
                        ->toDateString(),
                    'next_maintenance_date' => now()
                        ->addDays($data['next_days'])
                        ->toDateString(),
                    'status' => $data['status'],
                ]
            );
        }

        $this->command->info('Module 3 maintenance schedule demo data seeded successfully.');
    }
}
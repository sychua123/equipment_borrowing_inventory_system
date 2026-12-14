<?php

namespace Database\Seeders\Module3;

use App\Models\MaintenanceRecord;
use App\Models\RepairRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class RepairRecordSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        $repairs = [
            [
                'maintenance_description' => 'Repair minor scratches and inspect the laptop casing after equipment return.',
                'repair_description' => 'Cleaned the laptop casing and repaired minor surface scratches.',
                'repair_cost' => 35.00,
                'start_days' => -2,
                'completion_days' => -1,
                'repair_outcome' => 'successful',
                'remarks' => 'Laptop casing restored successfully.',
            ],
            [
                'maintenance_description' => 'Replace damaged projector remote control and test its functions.',
                'repair_description' => 'Replaced the damaged projector remote control and tested all buttons.',
                'repair_cost' => 60.00,
                'start_days' => -12,
                'completion_days' => -10,
                'repair_outcome' => 'successful',
                'remarks' => 'Replacement completed successfully.',
            ],
            [
                'maintenance_description' => 'Inspect camera autofocus mechanism and assess lens repair feasibility.',
                'repair_description' => 'Inspected the autofocus mechanism and confirmed internal lens damage.',
                'repair_cost' => 450.00,
                'start_days' => -25,
                'completion_days' => -20,
                'repair_outcome' => 'unsuccessful',
                'remarks' => 'Repair was unsuccessful because the lens mechanism is beyond economical repair.',
            ],
        ];

        foreach ($repairs as $data) {
            $record = MaintenanceRecord::where(
                'maintenance_description',
                $data['maintenance_description']
            )->firstOrFail();

            RepairRecord::updateOrCreate(
                [
                    'maintenance_record_id' => $record->id,
                ],
                [
                    'performed_by' => $admin->id,
                    'repair_description' => $data['repair_description'],
                    'repair_cost' => $data['repair_cost'],
                    'start_date' => now()->addDays($data['start_days']),
                    'completion_date' => now()->addDays($data['completion_days']),
                    'repair_outcome' => $data['repair_outcome'],
                    'remarks' => $data['remarks'],
                ]
            );
        }

        $this->command->info('Module 3 repair record demo data seeded successfully.');
    }
}
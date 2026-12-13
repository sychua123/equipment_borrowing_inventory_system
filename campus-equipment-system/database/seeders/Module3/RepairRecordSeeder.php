<?php

namespace Database\Seeders\Module3;

use App\Models\DamageReport;
use App\Models\MaintenanceRecord;
use App\Models\RepairRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class RepairRecordSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        // Find the completed corrective maintenance for the damaged laptop.
        $damageReport = DamageReport::where('description',
            'Laptop casing has minor scratches discovered during equipment return inspection.'
        )->firstOrFail();

        $maintenance = MaintenanceRecord::where(
            'damage_report_id',
            $damageReport->id
        )
            ->where('maintenance_type', 'corrective')
            ->firstOrFail();

        RepairRecord::firstOrCreate(
            [
                'maintenance_record_id' => $maintenance->id,
            ],
            [
                'performed_by' => $admin->id,
                'repair_description' => 'Repair minor scratches and inspect the laptop casing.',
                'repair_cost' => 150.00,
                'start_date' => now()->subDays(2),
                'completion_date' => now()->subDay(),
                'repair_outcome' => 'successful',
                'remarks' => 'Demo repair completed successfully. Repair cost is RM150.',
            ]
        );

        // Reflect the completed repair assessment in the damage report.
        $damageReport->update([
            'assessment_amount' => 150.00,
            'assessed_by' => $admin->id,
            'assessed_at' => now()->subDay(),
            'status' => 'resolved',
        ]);

        $this->command->info('Module 3 repair record demo data seeded successfully.');
    }
}

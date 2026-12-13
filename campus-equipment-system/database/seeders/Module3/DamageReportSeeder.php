<?php

namespace Database\Seeders\Module3;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\DamageReport;
use App\Models\User;
use Illuminate\Database\Seeder;

class DamageReportSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@example.com')->firstOrFail();

        // 1. Damage report originating from a Module 2 equipment return.
        $request = BorrowingRequest::where('user_id', $student->id)
            ->where('remarks', 'Demo request - damaged equipment returned.')
            ->firstOrFail();

        $item = BorrowingItem::where('borrowing_request_id', $request->id)
            ->where('equipment_id', 1)
            ->firstOrFail();

        DamageReport::firstOrCreate(
            [
                'borrowing_item_id' => $item->id,
            ],
            [
                'equipment_id' => $item->equipment_id,
                'reported_by' => $student->id,
                'incident_type' => 'minor_damage',
                'description' => 'Laptop casing has minor scratches discovered during equipment return inspection.',
                'evidence_url' => null,
                'assessment_amount' => null,
                'assessed_by' => null,
                'assessed_at' => null,
                'report_date' => now()->subDays(3),
                'status' => 'reported',
            ]
        );

        // Update the borrowing item to reflect successful report creation.
        $item->update([
            'damage_report_sync_status' => 'synced',
            'damage_report_synced_at' => now(),
            'damage_report_sync_error' => null,
        ]);

        // 2. Manually created Module 3 damage report.
        // No borrowing_item_id means this report cannot generate a borrowing damage fine.
        DamageReport::firstOrCreate(
            [
                'equipment_id' => 8,
                'description' => 'Projector displays intermittent image flickering during classroom operation.',
                'borrowing_item_id' => null,
            ],
            [
                'reported_by' => $admin->id,
                'incident_type' => 'major_damage',
                'evidence_url' => null,
                'assessment_amount' => null,
                'assessed_by' => null,
                'assessed_at' => null,
                'report_date' => now()->subDays(2),
                'status' => 'reported',
            ]
        );

        $this->command->info('Module 3 damage report demo data seeded successfully.');
    }
}

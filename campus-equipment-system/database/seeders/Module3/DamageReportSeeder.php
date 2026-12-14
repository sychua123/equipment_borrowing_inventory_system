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

        // 1. Damage report originating from Module 2.
        $request = BorrowingRequest::where('user_id', $student->id)
            ->where('remarks', 'Demo request - damaged equipment returned.')
            ->firstOrFail();

        $item = BorrowingItem::where('borrowing_request_id', $request->id)
            ->where('equipment_id', 1)
            ->firstOrFail();

        DamageReport::updateOrCreate(
            ['borrowing_item_id' => $item->id],
            [
                'equipment_id' => $item->equipment_id,
                'reported_by' => $student->id,
                'incident_type' => 'minor_damage',
                'description' => 'Laptop casing has minor scratches discovered during equipment return inspection.',
                'evidence_url' => null,
                'assessment_amount' => 35.00,
                'assessed_by' => $admin->id,
                'assessed_at' => now()->subDays(2),
                'report_date' => now()->subDays(3),
                'status' => 'assessed',
            ]
        );

        $item->update([
            'damage_report_sync_status' => 'synced',
            'damage_report_synced_at' => now(),
            'damage_report_sync_error' => null,
        ]);

        // 2. Additional manually created damage reports.
        $reports = [
            [
                'equipment_id' => 4,
                'description' => 'Laptop keyboard has several unresponsive keys during laboratory usage.',
                'incident_type' => 'minor_damage',
                'status' => 'reported',
                'report_days_ago' => 1,
                'assessment_amount' => null,
                'assessed' => false,
            ],
            [
                'equipment_id' => 5,
                'description' => 'Laptop battery drains unusually quickly and requires inspection.',
                'incident_type' => 'minor_damage',
                'status' => 'under_assessment',
                'report_days_ago' => 4,
                'assessment_amount' => null,
                'assessed' => false,
            ],
            [
                'equipment_id' => 6,
                'description' => 'Projector HDMI port is loose and the display connection is unstable.',
                'incident_type' => 'major_damage',
                'status' => 'assessed',
                'report_days_ago' => 8,
                'assessment_amount' => 280.00,
                'assessed' => true,
            ],
            [
                'equipment_id' => 7,
                'description' => 'Projector remote control is damaged and several buttons are not functioning.',
                'incident_type' => 'minor_damage',
                'status' => 'resolved',
                'report_days_ago' => 15,
                'assessment_amount' => 60.00,
                'assessed' => true,
            ],
            [
                'equipment_id' => 8,
                'description' => 'Projector displays intermittent image flickering during classroom operation.',
                'incident_type' => 'major_damage',
                'status' => 'under_assessment',
                'report_days_ago' => 3,
                'assessment_amount' => null,
                'assessed' => false,
            ],
            [
                'equipment_id' => 10,
                'description' => 'Camera lens has focusing problems and produces blurry images.',
                'incident_type' => 'major_damage',
                'status' => 'closed',
                'report_days_ago' => 30,
                'assessment_amount' => 450.00,
                'assessed' => true,
            ],
            [
                'equipment_id' => 12,
                'description' => 'Projector fan produces unusual noise during operation.',
                'incident_type' => 'minor_damage',
                'status' => 'reported',
                'report_days_ago' => 2,
                'assessment_amount' => null,
                'assessed' => false,
            ],
            [
                'equipment_id' => 15,
                'description' => 'Function generator output connector is physically damaged.',
                'incident_type' => 'major_damage',
                'status' => 'assessed',
                'report_days_ago' => 10,
                'assessment_amount' => 180.00,
                'assessed' => true,
            ],
            [
                'equipment_id' => 17,
                'description' => 'Portable speaker produces distorted sound at higher volume.',
                'incident_type' => 'minor_damage',
                'status' => 'resolved',
                'report_days_ago' => 20,
                'assessment_amount' => 120.00,
                'assessed' => true,
            ],
        ];

        foreach ($reports as $data) {
            $assessed = $data['assessed'];

            DamageReport::updateOrCreate(
                [
                    'equipment_id' => $data['equipment_id'],
                    'description' => $data['description'],
                    'borrowing_item_id' => null,
                ],
                [
                    'reported_by' => $admin->id,
                    'incident_type' => $data['incident_type'],
                    'evidence_url' => null,
                    'assessment_amount' => $data['assessment_amount'],
                    'assessed_by' => $assessed ? $admin->id : null,
                    'assessed_at' => $assessed
                        ? now()->subDays(max(1, $data['report_days_ago'] - 1))
                        : null,
                    'report_date' => now()->subDays($data['report_days_ago']),
                    'status' => $data['status'],
                ]
            );
        }

        $this->command->info('Module 3 damage report demo data seeded successfully.');
    }
}
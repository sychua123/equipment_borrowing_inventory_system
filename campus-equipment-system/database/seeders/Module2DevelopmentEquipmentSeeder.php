<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Module2DevelopmentEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        // Prevent temporary mock data from being seeded outside local development.
        if (! app()->environment('local')) {
            throw new RuntimeException(
                'This seeder can only run in the local development environment.'
            );
        }

        // Temporary categories for Module 2 development.
        DB::table('categories')->insertOrIgnore([
            ['id' => 10, 'category_name' => 'Laptop'],
            ['id' => 11, 'category_name' => 'Projector'],
            ['id' => 12, 'category_name' => 'Camera'],
            ['id' => 13, 'category_name' => 'Lab Instrument'],
            ['id' => 14, 'category_name' => 'Audio'],
        ]);

        // Temporary locations for Module 2 development.
        DB::table('locations')->insertOrIgnore([
            ['id' => 10, 'location_name' => 'Lab 1'],
            ['id' => 11, 'location_name' => 'Lab 2'],
            ['id' => 12, 'location_name' => 'Lab 3'],
            ['id' => 13, 'location_name' => 'Media Room'],
            ['id' => 14, 'location_name' => 'Electronics Lab'],
            ['id' => 15, 'location_name' => 'Store Room'],
        ]);

        // IDs and asset tags match Module 1's MockModuleData.
        $equipment = [
            [1, 'LAP-0001', 'Dell Latitude 5440 Laptop', 10, 10, 'available'],
            [2, 'LAP-0002', 'Dell Latitude 5440 Laptop', 10, 10, 'borrowed'],
            [3, 'LAP-0003', 'Lenovo ThinkPad E14 Laptop', 10, 11, 'borrowed'],
            [4, 'LAP-0004', 'Lenovo ThinkPad E14 Laptop', 10, 11, 'under_maintenance'],
            [5, 'LAP-0005', 'HP ProBook 440 Laptop', 10, 12, 'available'],
            [6, 'PRJ-0001', 'Epson EB-X51 Projector', 11, 10, 'available'],
            [7, 'PRJ-0002', 'Epson EB-X51 Projector', 11, 11, 'borrowed'],
            [8, 'PRJ-0003', 'BenQ MW560 Projector', 11, 12, 'under_maintenance'],
            [9, 'PRJ-0004', 'BenQ MW560 Projector', 11, 15, 'retired'],
            [10, 'CAM-0001', 'Canon EOS 90D Camera', 12, 13, 'available'],
            [11, 'CAM-0002', 'Canon EOS 90D Camera', 12, 13, 'borrowed'],
            [12, 'CAM-0003', 'Sony ZV-E10 Camera', 12, 13, 'lost'],
            [13, 'LAB-0001', 'Digital Oscilloscope', 13, 14, 'available'],
            [14, 'LAB-0002', 'Digital Multimeter', 13, 14, 'available'],
            [15, 'LAB-0003', 'Function Generator', 13, 14, 'available'],
            [16, 'AUD-0001', 'Rode Wireless Microphone', 14, 13, 'borrowed'],
            [17, 'AUD-0002', 'JBL Portable Speaker', 14, 13, 'available'],
        ];

        foreach ($equipment as [
            $id,
            $assetTag,
            $name,
            $categoryId,
            $locationId,
            $status
        ]) {
            DB::table('equipment')->insertOrIgnore([
                'id' => $id,
                'category_id' => $categoryId,
                'location_id' => $locationId,
                'asset_tag' => $assetTag,
                'equipment_name' => $name,
                'equipment_condition' => 'good',
                'status' => $status,
            ]);
        }

        $this->command->info(
            'Module 2 development equipment data has been seeded.'
        );
    }
}

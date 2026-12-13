<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Seed categories and retrieve their actual database IDs.
        $categories = [
            'Laptop' => 'Portable computers for coursework, coding, and lab sessions',
            'Projector' => 'Portable and classroom multimedia projectors',
            'Camera' => 'DSLR, mirrorless cameras, and photography kits',
            'Lab Instrument' => 'Electronic testing and measurement instruments',
            'Audio' => 'Wireless microphones, speakers, and recording gear',
        ];

        $categoryIds = [];

        foreach ($categories as $name => $description) {
            $id = DB::table('categories')
                ->where('category_name', $name)
                ->orderBy('id')
                ->value('id');

            if (!$id) {
                $id = DB::table('categories')->insertGetId([
                    'category_name' => $name,
                    'description' => $description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $categoryIds[$name] = $id;
        }

        // 2. Seed locations and retrieve their actual database IDs.
        $locations = [
            'Lab 1' => ['Block A', 'A-101'],
            'Datawave 1' => ['Block B', 'B-201'],
            'Lab 2' => ['Block A', 'A-102'],
            'Lab 3' => ['Block A', 'A-103'],
            'Media Room' => ['Block C', 'C-105'],
            'Electronics Lab' => ['Block D', 'D-204'],
            'Store Room' => ['Block A', 'A-001'],
        ];

        $locationIds = [];

        foreach ($locations as $name => [$building, $room]) {
            $id = DB::table('locations')
                ->where('location_name', $name)
                ->orderBy('id')
                ->value('id');

            if (!$id) {
                $id = DB::table('locations')->insertGetId([
                    'location_name' => $name,
                    'building' => $building,
                    'room_number' => $room,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $locationIds[$name] = $id;
        }

        // 3. Equipment records.
        // Category and location are identified by name, not hardcoded IDs.
        $items = [
            [1, 'Laptop', 'Lab 1', 'LAP-0001', 'Dell Latitude 5440 Laptop', 'Dell', 'Latitude 5440', 'DL5440-2026-001', '14-inch FHD, Intel Core i5, 16GB RAM, 512GB SSD', 'images/equipment/laptop.jpg', '2026-01-15', 3899.00, 'good', 'available', 'E00001'],
            [2, 'Laptop', 'Lab 1', 'LAP-0002', 'Dell Latitude 5440 Laptop', 'Dell', 'Latitude 5440', 'DL5440-2026-002', '14-inch FHD, Intel Core i5, 16GB RAM, 512GB SSD', 'images/equipment/laptop.jpg', '2026-01-15', 3899.00, 'good', 'borrowed', 'E00002'],
            [3, 'Laptop', 'Lab 2', 'LAP-0003', 'Lenovo ThinkPad E14 Laptop', 'Lenovo', 'ThinkPad E14 Gen 5', 'LNV-E14-2026-003', '14-inch IPS, Ryzen 7, 16GB RAM, 512GB SSD', 'images/equipment/laptop.jpg', '2026-02-10', 3650.00, 'good', 'borrowed', 'E00003'],
            [4, 'Laptop', 'Lab 2', 'LAP-0004', 'Lenovo ThinkPad E14 Laptop', 'Lenovo', 'ThinkPad E14 Gen 5', 'LNV-E14-2026-004', '14-inch IPS, Ryzen 7, 16GB RAM, 512GB SSD', 'images/equipment/laptop.jpg', '2026-02-10', 3650.00, 'minor_damage', 'under_maintenance', 'E00004'],
            [5, 'Laptop', 'Lab 3', 'LAP-0005', 'HP ProBook 440 Laptop', 'HP', 'ProBook 440 G10', 'HP440-2026-005', '14-inch FHD, Intel Core i7, 16GB RAM, 1TB SSD', 'images/equipment/laptop.jpg', '2026-03-05', 4299.00, 'good', 'available', 'E00005'],
            [6, 'Projector', 'Lab 1', 'PRJ-0001', 'Epson EB-X51 Projector', 'Epson', 'EB-X51', 'EPS-X51-2026-006', '3800 Lumens XGA 3LCD Projector with HDMI', 'images/equipment/projector.jpg', '2026-01-20', 2199.00, 'good', 'available', 'E00006'],
            [7, 'Projector', 'Lab 2', 'PRJ-0002', 'Epson EB-X51 Projector', 'Epson', 'EB-X51', 'EPS-X51-2026-007', '3800 Lumens XGA 3LCD Projector with HDMI', 'images/equipment/projector.jpg', '2026-01-20', 2199.00, 'good', 'available', 'E00007'],
            [8, 'Projector', 'Lab 3', 'PRJ-0003', 'BenQ MW560 Projector', 'BenQ', 'MW560', 'BNQ-560-2026-008', '4000 Lumens WXGA Business & Education Projector', 'images/equipment/projector.jpg', '2026-02-18', 2450.00, 'minor_damage', 'under_maintenance', 'E00008'],
            [9, 'Projector', 'Store Room', 'PRJ-0004', 'BenQ MW560 Projector', 'BenQ', 'MW560', 'BNQ-560-2026-009', '4000 Lumens WXGA Projector (Decommissioned unit)', 'images/equipment/projector.jpg', '2024-05-12', 2350.00, 'major_damage', 'retired', 'E00009'],
            [10, 'Camera', 'Media Room', 'CAM-0001', 'Canon EOS 90D Camera', 'Canon', 'EOS 90D', 'CN90D-2026-010', '32.5MP APS-C DSLR Camera with 18-135mm IS USM Lens', 'images/equipment/camera.jpg', '2026-03-12', 5699.00, 'good', 'available', 'E00010'],
            [11, 'Camera', 'Media Room', 'CAM-0002', 'Sony ZV-E10 Camera', 'Sony', 'ZV-E10', 'SNY-ZVE10-2026-011', '24.2MP Mirrorless Vlogging Camera with 16-50mm Kit Lens', 'images/equipment/camera.jpg', '2026-03-18', 3499.00, 'good', 'lost', 'E00011'],
            [12, 'Projector', 'Datawave 1', 'PROJECTOR-0001', 'Projector 1', 'ViewSonic', 'ProV2234', 'N28016SD215', 'Freestyle Smart Android LED Mini Projector.', 'images/equipment/projector.jpg', '2026-12-10', 599.00, 'good', 'available', 'E00012'],
            [13, 'Lab Instrument', 'Electronics Lab', 'LAB-0001', 'Digital Oscilloscope', 'Rigol', 'DS1054Z', 'RGL-1054Z-2026-013', '50MHz 4-Channel Digital Storage Oscilloscope', 'images/equipment/lab.jpg', '2026-01-28', 1850.00, 'good', 'available', 'E00013'],
            [14, 'Lab Instrument', 'Electronics Lab', 'LAB-0002', 'Digital Multimeter', 'Fluke', '117 True-RMS', 'FLK-117-2026-014', 'True-RMS Electrician Multimeter with Non-Contact Voltage', 'images/equipment/lab.jpg', '2026-01-28', 980.00, 'good', 'borrowed', 'E00014'],
            [15, 'Lab Instrument', 'Electronics Lab', 'LAB-0003', 'Function Generator', 'Siglent', 'SDG1032X', 'SGL-1032X-2026-015', '30MHz Dual-Channel Function/Arbitrary Waveform Generator', 'images/equipment/lab.jpg', '2026-02-05', 1620.00, 'good', 'available', 'E00015'],
            [16, 'Audio', 'Media Room', 'AUD-0001', 'Rode Wireless Microphone', 'Rode', 'Wireless GO II', 'RDE-WGO2-2026-016', 'Dual-Channel Wireless Microphone System', 'images/equipment/audio.jpg', '2026-03-22', 1299.00, 'good', 'borrowed', 'E00016'],
            [17, 'Audio', 'Media Room', 'AUD-0002', 'JBL Portable Speaker', 'JBL', 'Charge 5', 'JBL-CHG5-2026-017', 'Portable Waterproof Bluetooth Speaker for Events', 'images/equipment/audio.jpg', '2026-03-25', 799.00, 'good', 'available', 'E00017'],
        ];

        $rows = array_map(function (array $row) use ($categoryIds, $locationIds, $now) {
            return [
                'id' => $row[0],
                'category_id' => $categoryIds[$row[1]],
                'location_id' => $locationIds[$row[2]],
                'asset_tag' => $row[3],
                'equipment_name' => $row[4],
                'brand' => $row[5],
                'model' => $row[6],
                'serial_number' => $row[7],
                'description' => $row[8],
                'image_path' => $row[9],
                'purchase_date' => $row[10],
                'purchase_cost' => $row[11],
                'equipment_condition' => $row[12],
                'status' => $row[13],
                'public_id' => $row[14],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }, $items);

        // 4. Insert or update equipment records.
        DB::table('equipment')->upsert($rows, ['id'], [
            'category_id',
            'location_id',
            'asset_tag',
            'equipment_name',
            'brand',
            'model',
            'serial_number',
            'description',
            'image_path',
            'purchase_date',
            'purchase_cost',
            'equipment_condition',
            'status',
            'public_id',
            'updated_at',
        ]);
    }
}
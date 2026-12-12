<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Seed official categories (IDs 1-5)
        DB::table('categories')->upsert([
            ['id' => 1, 'category_name' => 'Laptop', 'description' => 'Portable computers for coursework, coding, and lab sessions'],
            ['id' => 2, 'category_name' => 'Projector', 'description' => 'Portable and classroom multimedia projectors'],
            ['id' => 3, 'category_name' => 'Camera', 'description' => 'DSLR, mirrorless cameras, and photography kits'],
            ['id' => 4, 'category_name' => 'Lab Instrument', 'description' => 'Electronic testing and measurement instruments'],
            ['id' => 5, 'category_name' => 'Audio', 'description' => 'Wireless microphones, speakers, and recording gear'],
        ], ['id'], ['category_name', 'description']);

        // 2. Seed official locations (IDs 1-7)
        DB::table('locations')->upsert([
            ['id' => 1, 'location_name' => 'Lab 1', 'building' => 'Block A', 'room_number' => 'A-101'],
            ['id' => 2, 'location_name' => 'Datawave 1', 'building' => 'Block B', 'room_number' => 'B-201'],
            ['id' => 3, 'location_name' => 'Lab 2', 'building' => 'Block A', 'room_number' => 'A-102'],
            ['id' => 4, 'location_name' => 'Lab 3', 'building' => 'Block A', 'room_number' => 'A-103'],
            ['id' => 5, 'location_name' => 'Media Room', 'building' => 'Block C', 'room_number' => 'C-105'],
            ['id' => 6, 'location_name' => 'Electronics Lab', 'building' => 'Block D', 'room_number' => 'D-204'],
            ['id' => 7, 'location_name' => 'Store Room', 'building' => 'Block A', 'room_number' => 'A-001'],
        ], ['id'], ['location_name', 'building', 'room_number']);

        // 3. Seed 17 equipment records (IDs align with DatabaseSeeder sample tickets: #4 Laptop, #7 & #9 Projector, #11 Camera)
        $items = [
            [1, 1, 1, 'LAP-0001', 'Dell Latitude 5440 Laptop', 'Dell', 'Latitude 5440', 'DL5440-2026-001', '14-inch FHD, Intel Core i5, 16GB RAM, 512GB SSD', '2026-01-15', 3899.00, 'good', 'available', 'E00001'],
            [2, 1, 1, 'LAP-0002', 'Dell Latitude 5440 Laptop', 'Dell', 'Latitude 5440', 'DL5440-2026-002', '14-inch FHD, Intel Core i5, 16GB RAM, 512GB SSD', '2026-01-15', 3899.00, 'good', 'borrowed', 'E00002'],
            [3, 1, 3, 'LAP-0003', 'Lenovo ThinkPad E14 Laptop', 'Lenovo', 'ThinkPad E14 Gen 5', 'LNV-E14-2026-003', '14-inch IPS, Ryzen 7, 16GB RAM, 512GB SSD', '2026-02-10', 3650.00, 'good', 'borrowed', 'E00003'],
            [4, 1, 3, 'LAP-0004', 'Lenovo ThinkPad E14 Laptop', 'Lenovo', 'ThinkPad E14 Gen 5', 'LNV-E14-2026-004', '14-inch IPS, Ryzen 7, 16GB RAM, 512GB SSD', '2026-02-10', 3650.00, 'minor_damage', 'under_maintenance', 'E00004'],
            [5, 1, 4, 'LAP-0005', 'HP ProBook 440 Laptop', 'HP', 'ProBook 440 G10', 'HP440-2026-005', '14-inch FHD, Intel Core i7, 16GB RAM, 1TB SSD', '2026-03-05', 4299.00, 'good', 'available', 'E00005'],
            [6, 2, 1, 'PRJ-0001', 'Epson EB-X51 Projector', 'Epson', 'EB-X51', 'EPS-X51-2026-006', '3800 Lumens XGA 3LCD Projector with HDMI', '2026-01-20', 2199.00, 'good', 'available', 'E00006'],
            [7, 2, 3, 'PRJ-0002', 'Epson EB-X51 Projector', 'Epson', 'EB-X51', 'EPS-X51-2026-007', '3800 Lumens XGA 3LCD Projector with HDMI', '2026-01-20', 2199.00, 'good', 'borrowed', 'E00007'],
            [8, 2, 4, 'PRJ-0003', 'BenQ MW560 Projector', 'BenQ', 'MW560', 'BNQ-560-2026-008', '4000 Lumens WXGA Business & Education Projector', '2026-02-18', 2450.00, 'minor_damage', 'under_maintenance', 'E00008'],
            [9, 2, 7, 'PRJ-0004', 'BenQ MW560 Projector', 'BenQ', 'MW560', 'BNQ-560-2026-009', '4000 Lumens WXGA Projector (Decommissioned unit)', '2024-05-12', 2350.00, 'major_damage', 'retired', 'E00009'],
            [10, 3, 5, 'CAM-0001', 'Canon EOS 90D Camera', 'Canon', 'EOS 90D', 'CN90D-2026-010', '32.5MP APS-C DSLR Camera with 18-135mm IS USM Lens', '2026-03-12', 5699.00, 'good', 'available', 'E00010'],
            [11, 3, 5, 'CAM-0002', 'Sony ZV-E10 Camera', 'Sony', 'ZV-E10', 'SNY-ZVE10-2026-011', '24.2MP Mirrorless Vlogging Camera with 16-50mm Kit Lens', '2026-03-18', 3499.00, 'good', 'borrowed', 'E00011'],
            [12, 2, 2, 'PROJECTOR-0001', 'Projector 1', 'ViewSonic', 'ProV2234', 'N28016SD215', 'Freestyle Smart Android LED Mini Projector.', '2026-12-10', 599.00, 'good', 'available', 'E00012'],
            [13, 4, 6, 'LAB-0001', 'Digital Oscilloscope', 'Rigol', 'DS1054Z', 'RGL-1054Z-2026-013', '50MHz 4-Channel Digital Storage Oscilloscope', '2026-01-28', 1850.00, 'good', 'available', 'E00013'],
            [14, 4, 6, 'LAB-0002', 'Digital Multimeter', 'Fluke', '117 True-RMS', 'FLK-117-2026-014', 'True-RMS Electrician Multimeter with Non-Contact Voltage', '2026-01-28', 980.00, 'good', 'available', 'E00014'],
            [15, 4, 6, 'LAB-0003', 'Function Generator', 'Siglent', 'SDG1032X', 'SGL-1032X-2026-015', '30MHz Dual-Channel Function/Arbitrary Waveform Generator', '2026-02-05', 1620.00, 'good', 'available', 'E00015'],
            [16, 5, 5, 'AUD-0001', 'Rode Wireless Microphone', 'Rode', 'Wireless GO II', 'RDE-WGO2-2026-016', 'Dual-Channel Wireless Microphone System', '2026-03-22', 1299.00, 'good', 'borrowed', 'E00016'],
            [17, 5, 5, 'AUD-0002', 'JBL Portable Speaker', 'JBL', 'Charge 5', 'JBL-CHG5-2026-017', 'Portable Waterproof Bluetooth Speaker for Events', '2026-03-25', 799.00, 'good', 'available', 'E00017'],
        ];

        $rows = array_map(fn (array $row) => [
            'id' => $row[0],
            'category_id' => $row[1],
            'location_id' => $row[2],
            'asset_tag' => $row[3],
            'equipment_name' => $row[4],
            'brand' => $row[5],
            'model' => $row[6],
            'serial_number' => $row[7],
            'description' => $row[8],
            'purchase_date' => $row[9],
            'purchase_cost' => $row[10],
            'equipment_condition' => $row[11],
            'status' => $row[12],
            'public_id' => $row[13],
            'created_at' => $now,
            'updated_at' => $now,
        ], $items);

        DB::table('equipment')->upsert($rows, ['id'], [
            'category_id',
            'location_id',
            'asset_tag',
            'equipment_name',
            'brand',
            'model',
            'serial_number',
            'description',
            'purchase_date',
            'purchase_cost',
            'equipment_condition',
            'status',
            'public_id',
            'updated_at',
        ]);
    }
}
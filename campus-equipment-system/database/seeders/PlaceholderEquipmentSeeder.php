<?php
// Author: Lai Chee Kit
// Module 4: placeholder equipment rows so tickets can point at equipment before Module 1's data is loaded.
// The template's tickets.equipment_id is a foreign key to the "equipment" table, so the row must exist.
// Module 1 owns this data. This seeder only adds rows that are missing and never changes existing ones.

namespace Database\Seeders;

use App\Services\Api\MockModuleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PlaceholderEquipmentSeeder extends Seeder
{
    // Every ID the built-in fake data (MockModuleData) offers in the equipment dropdown.
    // Taken from the fake data itself, so a Fault ticket on any listed item has a row to point at.
    private function ids(): array
    {
        $answer = app(MockModuleData::class)->respond(config('module4.module1.paths.equipment'), []);

        return array_column($answer['data'] ?? [], 'equipmentID');
    }

    public function run(): void
    {
        DB::table('categories')->insertOrIgnore([
            ['id' => 1, 'category_name' => 'Placeholder', 'description' => 'Temporary until Module 1 data is loaded'],
        ]);

        DB::table('locations')->insertOrIgnore([
            ['id' => 1, 'location_name' => 'Placeholder', 'building' => null, 'room_number' => null, 'description' => 'Temporary until Module 1 data is loaded'],
        ]);

        foreach ($this->ids() as $id) {
            DB::table('equipment')->insertOrIgnore([
                'id' => $id,
                'category_id' => 1,
                'location_id' => 1,
                'asset_tag' => sprintf('PLACEHOLDER-%04d', $id),
                'equipment_name' => 'Placeholder item '.$id,
                'status' => 'available',
            ]);
        }
    }
}

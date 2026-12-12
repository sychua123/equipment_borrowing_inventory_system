<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class PlaceholderEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EquipmentSeeder::class);
    }
}
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class Module2DevelopmentEquipmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EquipmentSeeder::class);
    }
}
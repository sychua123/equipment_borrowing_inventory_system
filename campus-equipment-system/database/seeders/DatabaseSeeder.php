<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Module 2
use Database\Seeders\Module2\BorrowingRequestSeeder;
use Database\Seeders\Module2\BorrowingItemSeeder;
use Database\Seeders\Module2\FineSeeder;

// Module 3
use Database\Seeders\Module3\DamageReportSeeder;
use Database\Seeders\Module3\MaintenanceScheduleSeeder;
use Database\Seeders\Module3\MaintenanceRecordSeeder;
use Database\Seeders\Module3\RepairRecordSeeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Shared accounts and equipment
            UserSeeder::class,
            EquipmentSeeder::class,

            // Module 4
            Module4Seeder::class,

            // Module 2 - Borrowing
            BorrowingRequestSeeder::class,
            BorrowingItemSeeder::class,

            // Module 3 - Maintenance and Damage
            DamageReportSeeder::class,
            MaintenanceScheduleSeeder::class,
            MaintenanceRecordSeeder::class,
            RepairRecordSeeder::class,

            // Module 2 - Fines (after Module 3 assessments)
            FineSeeder::class,
        ]);
    }
}

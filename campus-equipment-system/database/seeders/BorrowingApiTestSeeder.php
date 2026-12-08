<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Location;
use App\Models\Equipment;
use App\Models\BorrowingRequest;
use App\Models\BorrowingItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Carbon\Carbon;

class BorrowingApiTestSeeder extends Seeder
{
    public function run(): void
    {
        $suffix = Str::lower(Str::random(8));

        // 1. Create a student
        $student = User::factory()->create([
            'name' => 'API Test Student',
            'email' => 'api-test-' . $suffix . '@example.com',
        ]);

        $student->role = 'student';
        $student->save();

        // 2. Create an equipment category
        $category = Category::create([
            'category_name' => 'API Test Category ' . $suffix,
            'description' => 'Temporary category for API testing.',
        ]);

        // 3. Create a location
        $location = Location::create([
            'location_name' => 'API Test Location ' . $suffix,
            'building' => 'Test Building',
            'room_number' => 'T01',
            'description' => 'Temporary location for API testing.',
        ]);

        // 4. Create equipment
        $equipment = Equipment::create([
            'category_id' => $category->id,
            'location_id' => $location->id,
            'asset_tag' => 'API-' . $suffix,
            'equipment_name' => 'API Test Laptop',
            'equipment_condition' => 'good',
            'status' => 'borrowed',
        ]);

        // 5. Create a borrowing request
        $borrowingRequest = BorrowingRequest::create([
            'user_id' => $student->id,
            'request_date' => Carbon::now()->subDays(6),
            'status' => 'issued',
        ]);

        // 6. Create an overdue borrowing item
        BorrowingItem::create([
            'borrowing_request_id' => $borrowingRequest->id,
            'equipment_id' => $equipment->id,
            'borrow_date' => Carbon::now()->subDays(6),
            'expected_return_date' => Carbon::today()->subDays(2),
            'actual_return_date' => null,
            'status' => 'issued',
        ]);

        $this->command->info('Temporary borrowing API test data created.');
        $this->command->info('Equipment: ' . $equipment->equipment_name);
        $this->command->info('Asset Tag: ' . $equipment->asset_tag);
        $this->command->info('Borrower: ' . $student->name);
    }
}

<?php

namespace Database\Seeders\Module2;

use App\Models\BorrowingItem;
use App\Models\BorrowingRequest;
use App\Models\User;
use App\Services\FineManagementService;
use Illuminate\Database\Seeder;

class FineSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@example.com')->firstOrFail();
        $staff = User::where('email', 'staff@example.com')->firstOrFail();

        $fineService = app(FineManagementService::class);

        /*
         * 1. Overdue fine
         * Expected result: 3 overdue days x RM2 = RM6.
         */
        $overdueRequest = BorrowingRequest::where('user_id', $staff->id)
            ->where('remarks', 'Demo request - overdue equipment.')
            ->firstOrFail();

        $overdueItem = BorrowingItem::where(
            'borrowing_request_id',
            $overdueRequest->id
        )
            ->where('equipment_id', 16)
            ->firstOrFail();

        $fineService->updateOverdueFine($overdueItem);

        /*
         * 2. Lost equipment fine
         * Expected replacement cost: RM3,000.
         * Equipment 11 purchase cost: RM3,499.
         */
        $lostRequest = BorrowingRequest::where('user_id', $student->id)
            ->where('remarks', 'Demo request - lost equipment.')
            ->firstOrFail();

        $lostItem = BorrowingItem::where(
            'borrowing_request_id',
            $lostRequest->id
        )
            ->where('equipment_id', 11)
            ->firstOrFail();

        $fineService->updateLostFine($lostItem, 3000.00);

        /*
         * 3. Damage fine
         * Module 3 must have completed the repair assessment first.
         * Expected repair cost: RM150.
         */
        $damageRequest = BorrowingRequest::where('user_id', $student->id)
            ->where('remarks', 'Demo request - damaged equipment returned.')
            ->firstOrFail();

        $damageItem = BorrowingItem::where(
            'borrowing_request_id',
            $damageRequest->id
        )
            ->where('equipment_id', 1)
            ->firstOrFail();

        $fineService->updateDamageFine($damageItem);

        $this->command->info('Module 2 fine demo data seeded successfully.');
    }
}

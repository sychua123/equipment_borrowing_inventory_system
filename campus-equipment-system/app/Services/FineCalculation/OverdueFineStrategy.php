<?php

namespace App\Services\FineCalculation;

use App\Models\BorrowingItem;
use Carbon\Carbon;

class OverdueFineStrategy implements FineCalculationStrategy
{
    private const FINE_PER_DAY = 2.00;

    public function calculate(BorrowingItem $item): float
    {
        // No overdue fine if the equipment has already been returned.
        if ($item->actual_return_date !== null) {
            return 0.00;
        }

        // Only calculate fines for issued or overdue equipment.
        if (!in_array($item->status, ['issued', 'overdue'])) {
            return 0.00;
        }

        $expectedReturnDate = Carbon::parse(
            $item->expected_return_date
        );

        $today = Carbon::today();

        // No fine if the return deadline has not passed.
        if ($today->lessThanOrEqualTo($expectedReturnDate->startOfDay())) {
            return 0.00;
        }

        // Calculate the number of overdue calendar days.
        $overdueDays = $expectedReturnDate
            ->startOfDay()
            ->diffInDays($today);

        // RM2 per overdue day.
        $fineAmount = $overdueDays * self::FINE_PER_DAY;

        return round($fineAmount, 2);
    }
}

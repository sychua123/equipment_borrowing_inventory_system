<?php

namespace App\Services;

use App\Models\BorrowingItem;
use App\Models\Fine;
use App\Services\FineCalculation\DamageFineStrategy;
use App\Services\FineCalculation\FineCalculationService;
use App\Services\FineCalculation\OverdueFineStrategy;
use Illuminate\Support\Facades\DB;

class FineManagementService
{
    /**
     * Calculate and save the overdue fine for a borrowing item.
     */
    public function updateOverdueFine(BorrowingItem $item): ?Fine
    {
        $calculator = new FineCalculationService(
            new OverdueFineStrategy()
        );

        $fineAmount = $calculator->calculateFine($item);

        if ($fineAmount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($item, $fineAmount) {
            $fine = Fine::where('borrowing_item_id', $item->id)
                ->where('fine_type', 'overdue')
                ->lockForUpdate()
                ->first();

            if ($fine) {
                // Do not change the amount of a fine that is already paid.
                if ($fine->payment_status === 'paid') {
                    return $fine;
                }

                $fine->fine_amount = $fineAmount;
                $fine->fine_description = 'Overdue fine for borrowing equipment.';
                $fine->save();

                return $fine;
            }

            return Fine::create([
                'borrowing_item_id' => $item->id,
                'fine_type' => 'overdue',
                'fine_description' => 'Overdue fine for borrowing equipment.',
                'fine_amount' => $fineAmount,
                'assessment_status' => 'not_required',
                'payment_status' => 'unpaid',
                'issued_at' => now(),
            ]);
        });
    }

    /**
     * Calculate and save the damage fine after Module 3 assessment.
     */
    public function updateDamageFine(BorrowingItem $item): ?Fine
    {
        $calculator = new FineCalculationService(
            new DamageFineStrategy()
        );

        $fineAmount = $calculator->calculateFine($item);

        if ($fineAmount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($item, $fineAmount) {
            $fine = Fine::where('borrowing_item_id', $item->id)
                ->where('fine_type', 'damage')
                ->lockForUpdate()
                ->first();

            if ($fine) {
                if ($fine->payment_status === 'paid') {
                    return $fine;
                }

                $fine->fine_amount = $fineAmount;
                $fine->fine_description = 'Damage fine based on Module 3 assessment.';
                $fine->assessment_status = 'assessed';
                $fine->save();

                return $fine;
            }

            return Fine::create([
                'borrowing_item_id' => $item->id,
                'fine_type' => 'damage',
                'fine_description' => 'Damage fine based on Module 3 assessment.',
                'fine_amount' => $fineAmount,
                'assessment_status' => 'assessed',
                'payment_status' => 'unpaid',
                'issued_at' => now(),
            ]);
        });
    }
}

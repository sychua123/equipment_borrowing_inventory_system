<?php

namespace App\Services;

use App\Models\BorrowingItem;
use App\Models\Fine;
use App\Services\FineCalculation\DamageFineStrategy;
use App\Services\FineCalculation\FineCalculationService;
use App\Services\FineCalculation\OverdueFineStrategy;
use App\Services\FineCalculation\LostFineStrategy;
use App\Services\NotificationService;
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

           $fine = Fine::create([
            'borrowing_item_id' => $item->id,
            'fine_type' => 'overdue',
            'fine_description' => 'Overdue fine for borrowing equipment.',
            'fine_amount' => $fineAmount,
            'assessment_status' => 'not_required',
            'payment_status' => 'unpaid',
            'issued_at' => now(),
        ]);

        // Notify the borrower about the newly created fine.
        app(NotificationService::class)->fineIssued($fine);

        return $fine;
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
                $fine->fine_description = 'Damage fine based on Module 3 repair cost.';
                $fine->assessment_status = 'assessed';
                $fine->save();

                return $fine;
            }

            $fine = Fine::create([
                'borrowing_item_id' => $item->id,
                'fine_type' => 'damage',
                'fine_description' => 'Damage fine based on Module 3 repair cost.',
                'fine_amount' => $fineAmount,
                'assessment_status' => 'assessed',
                'payment_status' => 'unpaid',
                'issued_at' => now(),
            ]);

            // Notify the borrower about the newly created damage fine.
            app(NotificationService::class)->fineIssued($fine);

            return $fine;
        });
    }


    /**
     * Create or update the lost equipment replacement fine.
     *
     * The replacement cost is assessed by the Admin and must not
     * exceed the equipment's original purchase cost.
     */
    public function updateLostFine(
        BorrowingItem $item,
        float $replacementCost
    ): Fine {
        $item->loadMissing('equipment');

        $calculator = new FineCalculationService(
            new LostFineStrategy($replacementCost)
        );

        $fineAmount = $calculator->calculateFine($item);

        return DB::transaction(function () use ($item, $fineAmount) {
            $fine = Fine::where('borrowing_item_id', $item->id)
                ->where('fine_type', 'lost')
                ->lockForUpdate()
                ->first();

            if ($fine) {
                // Never modify an already-paid fine.
                if ($fine->payment_status === 'paid') {
                    return $fine;
                }

                $fine->fine_amount = $fineAmount;
                $fine->fine_description =
                    'Lost equipment replacement cost assessed by Admin.';
                $fine->assessment_status = 'assessed';
                $fine->save();

                return $fine;
            }

            $fine = Fine::create([
                'borrowing_item_id' => $item->id,
                'fine_type' => 'lost',
                'fine_description' =>
                    'Lost equipment replacement cost assessed by Admin.',
                'fine_amount' => $fineAmount,
                'assessment_status' => 'assessed',
                'payment_status' => 'unpaid',
                'issued_at' => now(),
            ]);

            // Notify the borrower about the newly created lost equipment fine.
            app(NotificationService::class)->fineIssued($fine);

            return $fine;
        });
    }
}

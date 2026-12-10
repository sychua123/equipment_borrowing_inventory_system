<?php

namespace App\Services\FineCalculation;

use App\Models\BorrowingItem;

class DamageFineStrategy implements FineCalculationStrategy
{
    public function calculate(BorrowingItem $item): float
    {
        // Retrieve all completed damage assessments
        // for this borrowing item.
        $assessedAmount = $item->damageReports()
            ->whereIn('incident_type', [
                'minor_damage',
                'major_damage'
            ])
            ->where('status', 'assessed')
            ->whereNotNull('assessment_amount')
            ->sum('assessment_amount');

        // No fine if Module 3 has not completed
        // any damage assessment.
        if ($assessedAmount <= 0) {
            return 0.00;
        }

        // Use the assessment amount provided by Module 3.
        return round((float) $assessedAmount, 2);
    }
}

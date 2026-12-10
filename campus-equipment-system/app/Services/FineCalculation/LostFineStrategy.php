<?php

namespace App\Services\FineCalculation;

use App\Models\BorrowingItem;
use InvalidArgumentException;

class LostFineStrategy implements FineCalculationStrategy
{
    private float $replacementCost;

    public function __construct(float $replacementCost)
    {
        $this->replacementCost = $replacementCost;
    }

    public function calculate(BorrowingItem $item): float
    {
        $purchaseCost = (float) $item->equipment->purchase_cost;

        if ($this->replacementCost <= 0) {
            throw new InvalidArgumentException(
                'Replacement cost must be greater than RM0.'
            );
        }

        if ($this->replacementCost > $purchaseCost) {
            throw new InvalidArgumentException(
                'Replacement cost cannot exceed the original purchase cost.'
            );
        }

        return round($this->replacementCost, 2);
    }
}

<?php

namespace App\Services\FineCalculation;

use App\Models\BorrowingItem;

class FineCalculationService
{
    private FineCalculationStrategy $strategy;

    public function __construct(FineCalculationStrategy $strategy)
    {
        $this->strategy = $strategy;
    }

    // Allow the calculation strategy to be changed.
    public function setStrategy(FineCalculationStrategy $strategy): void
    {
        $this->strategy = $strategy;
    }

    // Execute the selected calculation strategy.
    public function calculateFine(BorrowingItem $item): float
    {
        return $this->strategy->calculate($item);
    }
}

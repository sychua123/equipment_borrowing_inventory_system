<?php

namespace App\Services\FineCalculation;

use App\Models\BorrowingItem;

interface FineCalculationStrategy
{
    public function calculate(BorrowingItem $item): float;
}

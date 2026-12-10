<?php

namespace Tests\Unit;

use App\Models\BorrowingItem;
use App\Services\FineCalculation\DamageFineStrategy;
use App\Services\FineCalculation\FineCalculationService;
use App\Services\FineCalculation\OverdueFineStrategy;
use Carbon\Carbon;
use Mockery;
use Tests\TestCase;

class FineCalculationStrategyTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        Mockery::close();

        parent::tearDown();
    }

    // Test overdue fine calculation.
    public function test_overdue_fine_is_rm10_for_five_days(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');

        $item = new BorrowingItem([
            'expected_return_date' => '2026-12-01 17:00:00',
            'actual_return_date' => null,
            'status' => 'issued',
        ]);

        $service = new FineCalculationService(
            new OverdueFineStrategy()
        );

        $result = $service->calculateFine($item);

        $this->assertEquals(10.00, $result);
    }

    // Test that equipment returned on time has no overdue fine.
    public function test_no_overdue_fine_for_equipment_returned_on_time(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');

        $item = new BorrowingItem([
            'expected_return_date' => '2026-12-06 17:00:00',
            'actual_return_date' => null,
            'status' => 'issued',
        ]);

        $service = new FineCalculationService(
            new OverdueFineStrategy()
        );

        $result = $service->calculateFine($item);

        $this->assertEquals(0.00, $result);
    }

    // Test that returned equipment does not accumulate overdue fines.
    public function test_returned_equipment_has_no_additional_overdue_fine(): void
    {
        Carbon::setTestNow('2026-12-06 12:00:00');

        $item = new BorrowingItem([
            'expected_return_date' => '2026-12-01 17:00:00',
            'actual_return_date' => '2026-12-05 10:00:00',
            'status' => 'returned',
        ]);

        $service = new FineCalculationService(
            new OverdueFineStrategy()
        );

        $result = $service->calculateFine($item);

        $this->assertEquals(0.00, $result);
    }

    // Test damage fine calculation using Module 3 assessment.
    public function test_damage_fine_uses_module3_assessment_amount(): void
    {
        $query = Mockery::mock();

        $query->shouldReceive('whereIn')
            ->once()
            ->andReturnSelf();

        $query->shouldReceive('where')
            ->once()
            ->with('status', 'assessed')
            ->andReturnSelf();

        $query->shouldReceive('whereNotNull')
            ->once()
            ->with('assessment_amount')
            ->andReturnSelf();

        $query->shouldReceive('sum')
            ->once()
            ->with('assessment_amount')
            ->andReturn(150.00);

        $item = Mockery::mock(BorrowingItem::class)->makePartial();

        $item->shouldReceive('damageReports')
            ->once()
            ->andReturn($query);

        $service = new FineCalculationService(
            new DamageFineStrategy()
        );

        $result = $service->calculateFine($item);

        $this->assertEquals(150.00, $result);
    }

    // Test damage fine when there is no completed assessment.
    public function test_damage_fine_is_zero_without_assessment(): void
    {
        $query = Mockery::mock();

        $query->shouldReceive('whereIn')->once()->andReturnSelf();
        $query->shouldReceive('where')->once()->andReturnSelf();
        $query->shouldReceive('whereNotNull')->once()->andReturnSelf();

        $query->shouldReceive('sum')
            ->once()
            ->with('assessment_amount')
            ->andReturn(0);

        $item = Mockery::mock(BorrowingItem::class)->makePartial();

        $item->shouldReceive('damageReports')
            ->once()
            ->andReturn($query);

        $service = new FineCalculationService(
            new DamageFineStrategy()
        );

        $result = $service->calculateFine($item);

        $this->assertEquals(0.00, $result);
    }
}

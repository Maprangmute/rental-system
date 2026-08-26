<?php

namespace Tests\Unit;

use App\Services\UtilityCalculationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class UtilityCalculationTest extends TestCase
{
    public function test_utility_calculation_uses_decimal_usage_and_amount(): void
    {
        $result = (new UtilityCalculationService)->calculate('1500.00', '1620.00', '8.00');

        $this->assertSame('120.00', $result['usage']);
        $this->assertSame('960.00', $result['amount']);
    }

    public function test_current_reading_cannot_be_less_than_previous_without_reset(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new UtilityCalculationService)->calculate('100.00', '99.99', '8.00');
    }

    public function test_meter_reset_allows_lower_current_reading(): void
    {
        $result = (new UtilityCalculationService)->calculate('100.00', '5.00', '8.00', true);

        $this->assertSame('5.00', $result['usage']);
        $this->assertSame('40.00', $result['amount']);
    }
}

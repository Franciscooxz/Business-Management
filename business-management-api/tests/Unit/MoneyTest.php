<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_half_up_rounding_uses_two_decimals(): void
    {
        $this->assertSame('1.01', Money::round('1.005'));
        $this->assertSame('1.00', Money::round('1.004'));
        $this->assertSame('2.68', Money::round('2.675'));
        $this->assertSame('-1.01', Money::round('-1.005'));
        $this->assertSame('2000.00', Money::mul('1000.00', '2'));
        $this->assertTrue(Money::equals(1000, '1000.00'));
    }
}

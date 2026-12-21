<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_converts_decimal_amounts_to_cents_without_float_rounding(): void
    {
        $this->assertSame(530, Money::toCents('5.30'));
        $this->assertSame(530, Money::toCents('5.3'));
        $this->assertSame(500, Money::toCents('5'));
        $this->assertSame(5, Money::toCents('0.05'));
        $this->assertSame(-125, Money::toCents('-1.25'));
    }

    public function test_formats_cents_back_to_two_decimals(): void
    {
        $this->assertSame('5.30', Money::fromCents(530));
        $this->assertSame('5.00', Money::fromCents(500));
        $this->assertSame('0.05', Money::fromCents(5));
        $this->assertSame('-1.25', Money::fromCents(-125));
    }
}

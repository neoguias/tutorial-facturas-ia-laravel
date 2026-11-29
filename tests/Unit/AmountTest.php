<?php

namespace Tests\Unit;

use App\Support\Amount;
use PHPUnit\Framework\TestCase;

class AmountTest extends TestCase
{
    public function test_it_reads_amounts_written_the_spanish_way_or_with_a_decimal_point(): void
    {
        $this->assertSame(123456, Amount::cents('1.234,56'));
        $this->assertSame(123456, Amount::cents('1234,56'));
        $this->assertSame(123456, Amount::cents('1234.56 €'));
        $this->assertSame(1000.0, Amount::parse('1.000'));
        $this->assertSame(0.068, Amount::parse('0,068'));
        $this->assertNull(Amount::parse('12,3x'));
        $this->assertNull(Amount::parse(''));
    }

    public function test_it_writes_numbers_for_the_form_and_for_reading(): void
    {
        $this->assertSame('130,00', Amount::input(130, 2));
        $this->assertSame('0,068', Amount::input(0.068, 2));
        $this->assertSame('40', Amount::input(40));
        $this->assertSame('', Amount::input(null));
        $this->assertSame('1.234,56 €', Amount::euros(123456));
        $this->assertSame('1.000', Amount::quantity(1000));
    }
}

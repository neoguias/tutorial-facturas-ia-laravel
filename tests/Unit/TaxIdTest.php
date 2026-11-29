<?php

namespace Tests\Unit;

use App\Support\TaxId;
use PHPUnit\Framework\TestCase;

class TaxIdTest extends TestCase
{
    public function test_it_checks_the_letter_of_a_dni(): void
    {
        $this->assertTrue(TaxId::isValid('12345678Z'));
        $this->assertTrue(TaxId::isValid('00456123-x'));
        $this->assertFalse(TaxId::isValid('12345678A'));
        $this->assertSame('Z', TaxId::expectedControl('12345678A'));
    }

    public function test_it_checks_the_letter_of_a_nie(): void
    {
        $this->assertTrue(TaxId::isValid('X1234567L'));
        $this->assertFalse(TaxId::isValid('Y1234567L'));
        $this->assertSame('X', TaxId::expectedControl('Y1234567L'));
    }

    public function test_it_checks_the_control_character_of_a_company(): void
    {
        $this->assertTrue(TaxId::isValid('B00418723'));
        $this->assertTrue(TaxId::isValid('b-00.418.723'));
        $this->assertFalse(TaxId::isValid('B00793045'));
        $this->assertSame('2', TaxId::expectedControl('B00793045'));
    }

    public function test_public_bodies_end_in_a_letter(): void
    {
        $this->assertTrue(TaxId::isValid('P0000000J'));
        $this->assertFalse(TaxId::isValid('P00000000'));
    }

    public function test_anything_else_is_not_a_spanish_tax_id(): void
    {
        $this->assertNull(TaxId::expectedControl('ESB00418723X'));
        $this->assertNull(TaxId::expectedControl('1234'));
        $this->assertFalse(TaxId::isValid(null));
    }
}

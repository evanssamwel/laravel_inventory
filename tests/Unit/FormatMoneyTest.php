<?php

namespace Tests\Unit;

use Tests\TestCase;

class FormatMoneyTest extends TestCase
{
    public function test_it_formats_zero_positive_and_negative_amounts()
    {
        $this->assertSame('$0.00', format_money(0));
        $this->assertSame('$1,234.50', format_money(1234.5));
        $this->assertSame('-$12.30', format_money(-12.3));
    }
}

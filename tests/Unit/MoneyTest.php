<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public static function amounts(): array
    {
        return [
            ['tr', '1.250,50', 125050], ['en', '1,250.50', 125050],
            ['tr', '1250,5', 125050], ['en', '1250.5', 125050],
            ['tr', '1.250', 125000], ['en', '1,250', 125000],
            ['tr', ' 0,05 ', 5], ['en', '0', 0],
            ['tr', '12.345.678,90', 1234567890], ['en', '19.99', 1999],
            // Two readings or none: refused.
            ['tr', '12.50', null], ['en', '12,50', null], ['tr', '1,250.50', null], ['en', '1.250,50', null],
            ['tr', '1.25.000', null], ['en', '1,25,000', null], ['tr', '0.500', null], ['en', '1.250', null],
            ['en', '-5', null], ['en', '5 TL', null], ['en', '', null], ['en', '.5', null], ['en', '5.', null],
            ['en', '1e3', null], ['en', '99999999999', null], ['en', "5\n5", null],
        ];
    }

    #[DataProvider('amounts')]
    public function test_it_reads_amounts_the_way_the_language_writes_them(string $locale, string $input, ?int $cents): void
    {
        $this->assertSame($cents, Money::parse($input, $locale));
    }

    public function test_a_form_value_reads_back_as_the_same_amount(): void
    {
        foreach (['en', 'tr'] as $locale) {
            foreach ([0, 5, 99, 100, 125050, 100000000] as $cents) {
                $this->assertSame($cents, Money::parse(Money::input($cents, $locale), $locale));
            }
        }
    }
}

<?php

namespace Tests\Unit;

use App\Rules\LebaneseMobile;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LebaneseMobileTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function validNumbers(): array
    {
        return [
            'Alfa 03, local' => ['03 123 456', '+9613123456'],
            'Alfa 03 without the 0' => ['3123456', '+9613123456'],
            'Touch 70' => ['70123456', '+96170123456'],
            '71 with dashes' => ['71-123-456', '+96171123456'],
            '76 international' => ['+961 76 123 456', '+96176123456'],
            '78 with 00' => ['00961 78 123456', '+96178123456'],
            '79 with 961 and no plus' => ['96179123456', '+96179123456'],
            '81 with dots' => ['81.123.456', '+96181123456'],
            '03 international with the 0' => ['+961 03 123 456', '+9613123456'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function test_lebanese_mobiles_are_normalized(string $typed, string $expected): void
    {
        $this->assertSame($expected, LebaneseMobile::normalize($typed));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidNumbers(): array
    {
        return [
            'Beirut landline' => ['01 123 456'],
            'unknown prefix' => ['72 123 456'],
            'too short' => ['70 12345'],
            'too long' => ['70 1234567'],
            'letters' => ['70 ABC 456'],
            'another country' => ['+33 6 12 34 56 78'],
            'empty' => [''],
        ];
    }

    #[DataProvider('invalidNumbers')]
    public function test_other_numbers_are_refused(string $typed): void
    {
        $this->assertNull(LebaneseMobile::normalize($typed));
    }

    public function test_numbers_are_formatted_for_reading(): void
    {
        $this->assertSame('+961 70 123 456', LebaneseMobile::format('+96170123456'));
        $this->assertSame('+961 3 123 456', LebaneseMobile::format('+9613123456'));
        $this->assertSame('unknown', LebaneseMobile::format('unknown'));
    }
}

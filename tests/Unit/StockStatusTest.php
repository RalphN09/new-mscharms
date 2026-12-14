<?php

namespace Tests\Unit;

use App\Enums\StockStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StockStatusTest extends TestCase
{
    /**
     * @return array<string, array{int, StockStatus}>
     */
    public static function quantities(): array
    {
        return [
            'none left' => [0, StockStatus::OutOfStock],
            'one left' => [1, StockStatus::LowStock],
            'at threshold' => [3, StockStatus::LowStock],
            'above threshold' => [4, StockStatus::InStock],
        ];
    }

    #[DataProvider('quantities')]
    public function test_status_is_derived_from_quantity(int $quantity, StockStatus $expected): void
    {
        $this->assertSame($expected, StockStatus::fromQuantity($quantity, lowThreshold: 3));
    }

    public function test_labels_and_purchasability(): void
    {
        $this->assertSame('Only 2 left', StockStatus::LowStock->label(2));
        $this->assertSame('Sold out', StockStatus::OutOfStock->label(0));
        $this->assertFalse(StockStatus::OutOfStock->isPurchasable());
        $this->assertTrue(StockStatus::LowStock->isPurchasable());
    }
}

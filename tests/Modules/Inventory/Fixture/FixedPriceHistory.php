<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Application\ChartPeriod;
use App\Modules\Inventory\Application\DailyPrice;
use App\Modules\Inventory\Application\DailyPrices;
use App\Modules\Inventory\Application\Port\MetalPriceHistory;
use App\Modules\Inventory\Domain\ValueObject\Metal;

final readonly class FixedPriceHistory implements MetalPriceHistory
{
    /**
     * @param list<DailyPrice>|null $prices null: the market keeps no history
     */
    public function __construct(private ?array $prices = [])
    {
    }

    public function dailyPrices(Metal $metal, string $currency, ChartPeriod $period): ?DailyPrices
    {
        return null === $this->prices
            ? null
            : new DailyPrices(prices: $this->prices, source: 'test');
    }
}

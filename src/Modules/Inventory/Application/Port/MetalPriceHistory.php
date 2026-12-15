<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Port;

use App\Modules\Inventory\Application\ChartPeriod;
use App\Modules\Inventory\Application\DailyPrices;
use App\Modules\Inventory\Domain\ValueObject\Metal;

/**
 * What the inventory needs from the market to draw a chart: the daily closing price of a gram of the pure metal.
 */
interface MetalPriceHistory
{
    /**
     * @return DailyPrices|null oldest first; null when the market keeps no such history
     * @throws \InvalidArgumentException when the market does not know the metal
     */
    public function dailyPrices(Metal $metal, string $currency, ChartPeriod $period): ?DailyPrices;
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Acl;

use App\Modules\Inventory\Application\ChartPeriod;
use App\Modules\Inventory\Application\DailyPrice;
use App\Modules\Inventory\Application\DailyPrices;
use App\Modules\Inventory\Application\Port\MetalPriceHistory;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Market\Contracts\Dto\PricePointDto;
use App\Modules\Market\Contracts\Query\PriceHistory;

/**
 * The inventory's price history, read from the Market module.
 */
final readonly class MarketMetalPriceHistory implements MetalPriceHistory
{
    public function __construct(private PriceHistory $market)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function dailyPrices(Metal $metal, string $currency, ChartPeriod $period): ?DailyPrices
    {
        $series = $this->market->daily(metal: $metal->value, currency: $currency, period: $period->value);

        return $series->available && null !== $series->provider
            ? new DailyPrices(
                prices: \array_map(
                    static fn (PricePointDto $point): DailyPrice => new DailyPrice(day: $point->at, pricePerGram: $point->pricePerGram),
                    $series->points,
                ),
                source: $series->provider,
            )
            : null;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Application\Query;

use App\Modules\Market\Contracts\Dto\PricePointDto;
use App\Modules\Market\Contracts\Dto\PriceSeriesDto;
use App\Modules\Market\Contracts\Query\PriceHistory;
use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\Repository\PriceHistorySource;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * Answers the history query from the source. When the market cannot give the history the series is empty and marked
 * unavailable: a page can still show everything else.
 */
final readonly class PriceChart implements PriceHistory
{
    public function __construct(private PriceHistorySource $source)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function daily(string $metal, string $currency, string $period): PriceSeriesDto
    {
        $known = Metal::tryFrom($metal) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known metal', $metal));
        $span = Period::tryFrom($period) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known period', $period));

        try {
            $series = $this->source->series(metal: $known, currency: $currency, period: $span);
        } catch (PriceHistoryUnavailable) {
            return new PriceSeriesDto(points: [], available: false, provider: null);
        }

        return new PriceSeriesDto(
            points: \array_map(
                static fn (DailyClose $close): PricePointDto => new PricePointDto(at: $close->day->format('Y-m-d'), pricePerGram: $close->pricePerGram),
                $series->closes,
            ),
            available: true,
            provider: $series->provider,
        );
    }
}

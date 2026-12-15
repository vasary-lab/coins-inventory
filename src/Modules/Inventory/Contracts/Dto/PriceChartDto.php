<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

/**
 * The daily price of a gram of one pure metal over a period, for a chart.
 */
final readonly class PriceChartDto
{
    /**
     * @param list<ChartPointDto> $points oldest first; empty when the history is not available
     * @param bool $available false when the market keeps no such history
     * @param float|null $changePercent from the first day to the last; null without two points
     * @param string|null $source who gave the prices: "xaus"; null when nobody could
     */
    public function __construct(
        public string $period,
        public array $points,
        public bool $available,
        public ?float $changePercent,
        public ?string $source,
    ) {
    }
}

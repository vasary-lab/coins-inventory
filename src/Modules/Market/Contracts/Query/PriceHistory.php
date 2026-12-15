<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Query;

use App\Modules\Market\Contracts\Dto\PriceSeriesDto;

/**
 * Daily closing prices of a gram of a pure metal, for a chart.
 */
interface PriceHistory
{
    /**
     * @param string $metal "gold", "silver" or "platinum"
     * @param string $currency ISO 4217; the history is kept in USD and EUR
     * @param string $period "1m", "3m", "6m", "1y" or "5y"
     * @throws \InvalidArgumentException when the metal or the period is not known
     */
    public function daily(string $metal, string $currency, string $period): PriceSeriesDto;
}

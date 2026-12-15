<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Repository;

use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\PriceSeries;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * The daily closing prices of a gram of a pure metal, from the providers assigned to it.
 */
interface PriceHistorySource
{
    /**
     * @throws PriceHistoryUnavailable when no provider of the metal keeps such a history
     */
    public function series(Metal $metal, string $currency, Period $period): PriceSeries;
}

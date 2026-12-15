<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Repository;

use App\Modules\Market\Domain\SourcedPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * Today's price of a gram of a pure metal, from the providers assigned to it.
 */
interface SpotPriceSource
{
    /**
     * @throws SpotPriceUnavailable when no provider of the metal can give the price
     */
    public function spotPrice(Metal $metal, string $currency): SourcedPrice;
}

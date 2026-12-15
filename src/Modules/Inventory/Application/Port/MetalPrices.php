<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Port;

use App\Modules\Inventory\Application\SourcedPrice;
use App\Modules\Inventory\Domain\ValueObject\Metal;

/**
 * What the inventory needs from the market: today's price of a gram of the pure metal. The purity of a coin is
 * accounted for once, in the weight of pure metal it holds; the price is never scaled by it as well.
 */
interface MetalPrices
{
    /**
     * @return SourcedPrice|null minor units per gram; null when the market cannot tell
     * @throws \InvalidArgumentException when the market does not know the metal or the currency
     */
    public function pureMetalPerGram(Metal $metal, string $currency): ?SourcedPrice;
}

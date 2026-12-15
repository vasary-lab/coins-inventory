<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Provider;

use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * One company's price feed. Which metals it serves is decided in the module's configuration, not here: a provider is
 * asked only for the metals assigned to it (config/services of the module, `market.spot_providers`).
 */
interface SpotPriceProvider
{
    /**
     * The name the configuration and the quote history know it by: "xaus".
     */
    public function name(): string;

    /**
     * @throws SpotPriceUnavailable when the provider cannot give the price
     */
    public function spotPrice(Metal $metal, string $currency): ProvidedPrice;
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Provider;

use App\Modules\Market\Domain\SpotPrice;

/**
 * A price and where it really came from: the provider itself (fresh), or the HTTP cache in front of it.
 */
final readonly class ProvidedPrice
{
    public function __construct(public SpotPrice $price, public bool $fresh)
    {
    }
}

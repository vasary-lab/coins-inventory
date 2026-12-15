<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * A spot price and the provider that gave it.
 */
final readonly class SourcedPrice
{
    public function __construct(public SpotPrice $price, public string $provider)
    {
    }
}

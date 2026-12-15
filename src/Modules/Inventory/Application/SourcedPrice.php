<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Shared\Domain\Money;

/**
 * The price of a gram of a pure metal and who gave it.
 */
final readonly class SourcedPrice
{
    /**
     * @param string $source the provider's name, e.g. "xaus"
     */
    public function __construct(public Money $price, public string $source)
    {
    }
}

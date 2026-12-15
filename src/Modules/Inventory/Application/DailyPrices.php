<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

/**
 * The daily prices of a gram of a pure metal and who gave them.
 */
final readonly class DailyPrices
{
    /**
     * @param list<DailyPrice> $prices oldest first
     * @param string $source the provider's name, e.g. "xaus"
     */
    public function __construct(public array $prices, public string $source)
    {
    }
}

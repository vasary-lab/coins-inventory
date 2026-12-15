<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

/**
 * The closing price of a gram of pure metal on one day, in major units of a currency.
 */
final readonly class DailyPrice
{
    /**
     * @param string $day Y-m-d
     */
    public function __construct(public string $day, public float $pricePerGram)
    {
    }
}

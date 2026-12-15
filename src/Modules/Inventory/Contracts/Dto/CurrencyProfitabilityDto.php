<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

/**
 * Totals of every coin bought in one currency.
 */
final readonly class CurrencyProfitabilityDto
{
    /**
     * @param int $purchaseValue minor units of $currency
     * @param int $marketValue minor units of $currency
     * @param int $profitLoss minor units of $currency; negative is a loss
     * @param float $profitLossPercent of the purchase value, unrounded
     */
    public function __construct(
        public string $currency,
        public int $purchaseValue,
        public int $marketValue,
        public int $profitLoss,
        public float $profitLossPercent,
    ) {
    }
}

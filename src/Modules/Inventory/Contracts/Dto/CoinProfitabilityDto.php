<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

final readonly class CoinProfitabilityDto
{
    /**
     * @param int $purchasePrice minor units of $currency
     * @param int $marketValue minor units of $currency
     * @param int $profitLoss minor units of $currency; negative is a loss
     * @param float $profitLossPercent of the purchase price, unrounded
     */
    public function __construct(
        public string $coinId,
        public string $coinName,
        public string $currency,
        public int $purchasePrice,
        public int $marketValue,
        public int $profitLoss,
        public float $profitLossPercent,
    ) {
    }
}

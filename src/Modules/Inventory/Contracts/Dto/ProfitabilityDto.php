<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

final readonly class ProfitabilityDto
{
    /**
     * @param list<CoinProfitabilityDto> $coins ordered by name
     * @param list<CurrencyProfitabilityDto> $byCurrency ordered by currency code
     */
    public function __construct(public array $coins, public array $byCurrency)
    {
    }
}

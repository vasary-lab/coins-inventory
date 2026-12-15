<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Json;

use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Contracts\Dto\CoinProfitabilityDto;
use App\Modules\Inventory\Contracts\Dto\CurrencyProfitabilityDto;
use App\Modules\Inventory\Contracts\Dto\ProfitabilityDto;

/**
 * The JSON shape of the API and the MCP tools: amounts as decimal strings with two places ("2862.00"),
 * percentages rounded to two places.
 */
final readonly class InventoryJson
{
    /**
     * @return array<string, float|int|string>
     */
    public function coin(CoinDto $coin): array
    {
        return [
            'id' => $coin->id,
            'name' => $coin->name,
            'description' => $coin->description,
            'purchasePrice' => self::amount($coin->purchasePrice),
            'purchaseCurrency' => $coin->purchaseCurrency,
            'metal' => $coin->metal,
            'weight' => $coin->weight,
            'purity' => $coin->purity,
            'nominal' => $coin->nominal,
            'country' => $coin->country,
            'year' => $coin->year,
            'purchaseDate' => $coin->purchaseDate,
            'karats' => $coin->karats,
            'pureMetalWeight' => $coin->pureMetalWeight,
            'marketMetalPriceValue' => self::amount($coin->marketValue),
            'version' => $coin->version,
        ];
    }

    /**
     * @param list<CoinDto> $coins
     * @return list<array<string, float|int|string>>
     */
    public function coins(array $coins): array
    {
        return \array_map($this->coin(...), $coins);
    }

    /**
     * @return array{
     *     coins: list<array<string, bool|string>>,
     *     summary: array{byCurrency: array<string, array<string, bool|string>>}
     * }
     */
    public function profitability(ProfitabilityDto $profitability): array
    {
        $byCurrency = [];

        foreach ($profitability->byCurrency as $total) {
            $byCurrency[$total->currency] = $this->total($total);
        }

        return [
            'coins' => \array_map($this->coinProfitability(...), $profitability->coins),
            'summary' => ['byCurrency' => $byCurrency],
        ];
    }

    /**
     * Minor units as a decimal string: 286200 → "2862.00", -123 → "-1.23".
     */
    private static function amount(int $minorUnits): string
    {
        $absolute = \abs($minorUnits);

        return \sprintf('%s%d.%02d', 0 > $minorUnits ? '-' : '', \intdiv($absolute, 100), $absolute % 100);
    }

    private static function percent(float $percent): string
    {
        return \number_format($percent, 2, '.', '');
    }

    /**
     * @return array<string, bool|string>
     */
    private function coinProfitability(CoinProfitabilityDto $coin): array
    {
        return [
            'coinId' => $coin->coinId,
            'coinName' => $coin->coinName,
            'currency' => $coin->currency,
            'isProfitable' => 0 < $coin->profitLoss,
            'marketMetalPriceValue' => self::amount($coin->marketValue),
            'profitLossPercent' => self::percent($coin->profitLossPercent),
            'profitLossValue' => self::amount($coin->profitLoss),
            'purchasePrice' => self::amount($coin->purchasePrice),
        ];
    }

    /**
     * @return array<string, bool|string>
     */
    private function total(CurrencyProfitabilityDto $total): array
    {
        return [
            'isProfitable' => 0 < $total->profitLoss,
            'marketValue' => self::amount($total->marketValue),
            'profitLossPercent' => self::percent($total->profitLossPercent),
            'profitLossValue' => self::amount($total->profitLoss),
            'purchaseValue' => self::amount($total->purchaseValue),
        ];
    }
}

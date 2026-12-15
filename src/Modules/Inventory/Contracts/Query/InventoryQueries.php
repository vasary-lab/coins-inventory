<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Query;

use App\Modules\Inventory\Contracts\Dto\CoinCriteria;
use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use App\Modules\Inventory\Contracts\Dto\HoldingDto;
use App\Modules\Inventory\Contracts\Dto\PriceChartDto;
use App\Modules\Inventory\Contracts\Dto\ProfitabilityDto;

/**
 * What the screens, the API and the MCP tools read about the collection. Every value is priced at today's market.
 */
interface InventoryQueries
{
    /**
     * @param CoinCriteria|null $criteria which coins; every coin when none
     * @param CoinOrder $order what to order by: by the year of issue, the pure metal, the purchase date and price, the
     *     value today or its change since the purchase (in percent of the price)
     * @return list<CoinDto> ordered, ties by name
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function coins(?CoinCriteria $criteria = null, CoinOrder $order = CoinOrder::Name, bool $descending = false): array;

    /**
     * The nominals the collection has, to choose a filter from.
     *
     * @return list<int> ascending
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function nominals(): array;

    /**
     * @throws \UnexpectedValueException when the stored coin cannot be read
     */
    public function coin(string $id): ?CoinDto;

    /**
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function profitability(): ProfitabilityDto;

    /**
     * What the collection holds, per metal and purchase currency, in pure metal.
     *
     * @return list<HoldingDto> by metal, then currency
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function holdings(): array;

    /**
     * The daily price of a gram of a pure metal over a period, for the chart of a holding.
     *
     * @param string $metal "gold", "silver" or "platinum"
     * @param string $period "1m", "3m", "6m", "1y" or "5y"
     * @throws \InvalidArgumentException when the metal or the period is not known
     */
    public function priceChart(string $metal, string $currency, string $period): PriceChartDto;
}

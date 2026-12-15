<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Query;

use App\Modules\Inventory\Application\ChartPeriod;
use App\Modules\Inventory\Application\DailyPrice;
use App\Modules\Inventory\Application\Port\MetalPriceHistory;
use App\Modules\Inventory\Application\Port\MetalPrices;
use App\Modules\Inventory\Application\SourcedPrice;
use App\Modules\Inventory\Contracts\Dto\ChartPointDto;
use App\Modules\Inventory\Contracts\Dto\CoinCriteria;
use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use App\Modules\Inventory\Contracts\Dto\CoinProfitabilityDto;
use App\Modules\Inventory\Contracts\Dto\CurrencyProfitabilityDto;
use App\Modules\Inventory\Contracts\Dto\HoldingDto;
use App\Modules\Inventory\Contracts\Dto\PriceChartDto;
use App\Modules\Inventory\Contracts\Dto\ProfitabilityDto;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;

/**
 * The collection priced at today's market: the pure metal a coin holds (weight × purity) at the price of a gram of
 * the pure metal. A coin the market cannot price is worth 0, so it shows as a loss. The price is asked once for each
 * metal and currency, however many coins there are.
 */
final readonly class InventoryBoard implements InventoryQueries
{
    public function __construct(private CoinRepository $coins, private MetalPrices $prices, private MetalPriceHistory $history)
    {
    }

    /**
     * @return list<CoinDto>
     * @throws \UnexpectedValueException
     */
    public function coins(?CoinCriteria $criteria = null, CoinOrder $order = CoinOrder::Name, bool $descending = false): array
    {
        $coins = \array_values(\array_filter(
            $this->sortedCoins(),
            static fn (Coin $coin): bool => null === $criteria || self::matches(coin: $coin, criteria: $criteria),
        ));
        $prices = $this->prices($coins);
        $listed = [];

        foreach ($coins as $coin) {
            $listed[] = ['coin' => $coin, 'dto' => $this->coinDto(coin: $coin, prices: $prices)];
        }

        // The coins are in name order already, and the sort is stable: what ties keeps it, ascending in both directions.
        \usort($listed, static function (array $left, array $right) use ($order, $descending): int {
            $result = self::sortKey(order: $order, coin: $left['coin'], dto: $left['dto'])
                <=> self::sortKey(order: $order, coin: $right['coin'], dto: $right['dto']);

            return $descending
                ? -$result
                : $result;
        });

        return \array_map(static fn (array $row): CoinDto => $row['dto'], $listed);
    }

    /**
     * @return list<int>
     * @throws \UnexpectedValueException
     */
    public function nominals(): array
    {
        $nominals = \array_unique(\array_map(static fn (Coin $coin): int => $coin->nominal, $this->coins->all()));
        \sort($nominals);

        return $nominals;
    }

    /**
     * @throws \UnexpectedValueException
     */
    public function coin(string $id): ?CoinDto
    {
        try {
            $coin = $this->coins->get(Id::fromString($id));
        } catch (\InvalidArgumentException) {
            return null;
        }

        return null === $coin
            ? null
            : $this->coinDto(coin: $coin, prices: $this->prices([$coin]));
    }

    /**
     * @throws \UnexpectedValueException
     */
    public function profitability(): ProfitabilityDto
    {
        $coins = [];
        $totals = [];
        $sorted = $this->sortedCoins();
        $prices = $this->prices($sorted);

        foreach ($sorted as $coin) {
            $currency = $coin->purchasePrice->currency;
            $purchasePrice = $coin->purchasePrice->amount;
            $marketValue = $this->marketValue(coin: $coin, prices: $prices);
            $profitLoss = $marketValue - $purchasePrice;

            $coins[] = new CoinProfitabilityDto(
                coinId: (string)$coin->id,
                coinName: $coin->name,
                currency: $currency,
                purchasePrice: $purchasePrice,
                marketValue: $marketValue,
                profitLoss: $profitLoss,
                profitLossPercent: self::percent(part: $profitLoss, whole: $purchasePrice),
            );

            $totals[$currency]['purchaseValue'] = ($totals[$currency]['purchaseValue'] ?? 0) + $purchasePrice;
            $totals[$currency]['marketValue'] = ($totals[$currency]['marketValue'] ?? 0) + $marketValue;
        }

        \ksort($totals);
        $byCurrency = [];

        foreach ($totals as $currency => $total) {
            $profitLoss = $total['marketValue'] - $total['purchaseValue'];
            $byCurrency[] = new CurrencyProfitabilityDto(
                currency: $currency,
                purchaseValue: $total['purchaseValue'],
                marketValue: $total['marketValue'],
                profitLoss: $profitLoss,
                profitLossPercent: self::percent(part: $profitLoss, whole: $total['purchaseValue']),
            );
        }

        return new ProfitabilityDto(coins: $coins, byCurrency: $byCurrency);
    }

    /**
     * @return list<HoldingDto>
     * @throws \UnexpectedValueException
     */
    public function holdings(): array
    {
        $coins = $this->sortedCoins();
        $prices = $this->prices($coins);
        $metals = Metal::cases();
        $held = [];

        foreach ($coins as $coin) {
            $key = \sprintf('%d|%s', \array_search($coin->metal, $metals, true), $coin->purchasePrice->currency);
            $held[$key] ??= ['coin' => $coin, 'coins' => 0, 'weight' => Weight::zero(), 'purchase' => 0, 'market' => 0];
            $held[$key]['coins'] += 1;
            $held[$key]['weight'] = $held[$key]['weight']->add($coin->pureMetalWeight());
            $held[$key]['purchase'] += $coin->purchasePrice->amount;
            $held[$key]['market'] += $this->marketValue(coin: $coin, prices: $prices);
        }

        \ksort($held);

        return \array_values(\array_map(
            static fn (array $holding): HoldingDto => new HoldingDto(
                metal: $holding['coin']->metal->value,
                currency: $holding['coin']->purchasePrice->currency,
                coins: $holding['coins'],
                pureMetalWeight: $holding['weight']->grams,
                purchaseValue: $holding['purchase'],
                marketValue: $holding['market'],
                averagePurchasePerGram: $holding['purchase'] / $holding['weight']->grams,
                currentPricePerGram: $prices[self::priceKey($holding['coin'])]?->price->amount,
                priceSource: $prices[self::priceKey($holding['coin'])]?->source,
            ),
            $held,
        ));
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function priceChart(string $metal, string $currency, string $period): PriceChartDto
    {
        $known = Metal::tryFrom($metal) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known metal', $metal));
        $span = ChartPeriod::tryFrom($period) ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known period', $period));
        $history = $this->history->dailyPrices(metal: $known, currency: $currency, period: $span);

        if (null === $history) {
            return new PriceChartDto(period: $span->value, points: [], available: false, changePercent: null, source: null);
        }

        $prices = $history->prices;

        return new PriceChartDto(
            period: $span->value,
            points: \array_map(
                static fn (DailyPrice $price): ChartPointDto => new ChartPointDto(day: $price->day, pricePerGram: $price->pricePerGram),
                $prices,
            ),
            available: true,
            changePercent: self::change($prices),
            source: $history->source,
        );
    }

    /**
     * From the first day to the last, in percent; null without two days or from a price of nothing.
     *
     * @param list<DailyPrice> $prices
     */
    private static function change(array $prices): ?float
    {
        if (2 > \count($prices)) {
            return null;
        }

        $first = $prices[0]->pricePerGram;
        $last = $prices[\count($prices) - 1]->pricePerGram;

        return 0.0 === $first
            ? null
            : ($last - $first) / $first * 100;
    }

    private static function percent(int $part, int $whole): float
    {
        return 0 === $whole
            ? 0.0
            : $part / $whole * 100;
    }

    /**
     * @return list<Coin>
     * @throws \UnexpectedValueException
     */
    private function sortedCoins(): array
    {
        $coins = $this->coins->all();
        \usort(
            $coins,
            static fn (Coin $left, Coin $right): int => [$left->name, (string)$left->id] <=> [$right->name, (string)$right->id],
        );

        return $coins;
    }

    private static function sortKey(CoinOrder $order, Coin $coin, CoinDto $dto): int|float|string
    {
        return match ($order) {
            CoinOrder::Name => $coin->name,
            CoinOrder::Country => $coin->country->value,
            CoinOrder::Year => $coin->year,
            CoinOrder::Nominal => $coin->nominal,
            CoinOrder::PureMetal => $coin->pureMetalWeight()->grams,
            CoinOrder::PurchaseDate => $coin->purchaseDate->getTimestamp(),
            CoinOrder::PurchasePrice => $coin->purchasePrice->amount,
            CoinOrder::MarketValue => $dto->marketValue,
            CoinOrder::Change => self::percent(part: $dto->marketValue - $dto->purchasePrice, whole: $dto->purchasePrice),
        };
    }

    private static function matches(Coin $coin, CoinCriteria $criteria): bool
    {
        $day = $coin->purchaseDate->format('Y-m-d');
        $price = $coin->purchasePrice->amount;

        return (null === $criteria->purchasedFrom || $day >= $criteria->purchasedFrom)
            && (null === $criteria->purchasedTo || $day <= $criteria->purchasedTo)
            && (null === $criteria->priceFrom || $price >= $criteria->priceFrom)
            && (null === $criteria->priceTo || $price <= $criteria->priceTo)
            && (null === $criteria->nominal || $coin->nominal === $criteria->nominal);
    }

    private static function priceKey(Coin $coin): string
    {
        return $coin->metal->value . '|' . $coin->purchasePrice->currency;
    }

    /**
     * The price of a gram of pure metal for every metal and currency the coins need; null where the market cannot tell.
     *
     * @param list<Coin> $coins
     * @return array<string, SourcedPrice|null>
     */
    private function prices(array $coins): array
    {
        $prices = [];

        foreach ($coins as $coin) {
            $key = self::priceKey($coin);

            if (\array_key_exists($key, $prices)) {
                continue;
            }

            try {
                $prices[$key] = $this->prices->pureMetalPerGram(metal: $coin->metal, currency: $coin->purchasePrice->currency);
            } catch (\InvalidArgumentException) {
                $prices[$key] = null;
            }
        }

        return $prices;
    }

    /**
     * @param array<string, SourcedPrice|null> $prices
     */
    private function coinDto(Coin $coin, array $prices): CoinDto
    {
        return new CoinDto(
            id: (string)$coin->id,
            name: $coin->name,
            description: $coin->description,
            purchasePrice: $coin->purchasePrice->amount,
            purchaseCurrency: $coin->purchasePrice->currency,
            metal: $coin->metal->value,
            weight: $coin->weight->grams,
            purity: $coin->purity->percent,
            nominal: $coin->nominal,
            country: $coin->country->value,
            year: $coin->year,
            purchaseDate: $coin->purchaseDate->format(\DATE_ATOM),
            karats: $coin->karat()->value,
            pureMetalWeight: $coin->pureMetalWeight()->grams,
            marketValue: $this->marketValue(coin: $coin, prices: $prices),
            version: $coin->version->value,
        );
    }

    /**
     * Minor units of the purchase currency; 0 when the market cannot price the coin.
     *
     * @param array<string, SourcedPrice|null> $prices
     */
    private function marketValue(Coin $coin, array $prices): int
    {
        $sourced = $prices[self::priceKey($coin)] ?? null;

        if (null === $sourced) {
            return 0;
        }

        try {
            return $coin->metalValue($sourced->price)->amount;
        } catch (\InvalidArgumentException) {
            return 0;
        }
    }
}

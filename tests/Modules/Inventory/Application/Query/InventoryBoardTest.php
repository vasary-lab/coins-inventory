<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Query;

use App\Modules\Inventory\Application\DailyPrice;
use App\Modules\Inventory\Application\Query\InventoryBoard;
use App\Modules\Inventory\Contracts\Dto\ChartPointDto;
use App\Modules\Inventory\Contracts\Dto\CoinCriteria;
use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use App\Modules\Inventory\Contracts\Dto\CoinProfitabilityDto;
use App\Modules\Inventory\Contracts\Dto\HoldingDto;
use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Modules\Inventory\Fixture\FixedMetalPrices;
use App\Tests\Modules\Inventory\Fixture\FixedPriceHistory;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Gold at 20.00 per gram: the values below are the ones the inventory reported before its migration.
 */
final class InventoryBoardTest extends TestCase
{
    #[Test]
    public function pricesEveryCoinAtTheMarketOrderedByName(): void
    {
        $coins = self::board(2000)->coins();

        self::assertSame(['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf'], \array_map(static fn (CoinDto $coin): string => $coin->name, $coins));
        self::assertSame([31097, 62207, 62194], \array_map(static fn (CoinDto $coin): int => $coin->marketValue, $coins));
        self::assertSame(22, $coins[1]->karats);
        self::assertSame('2023-11-15T14:30:00+02:00', $coins[1]->purchaseDate);
    }

    #[Test]
    public function findsOneCoin(): void
    {
        $board = self::board(2000);

        self::assertSame('Maple Leaf', $board->coin(CoinFixture::MAPLE_LEAF)?->name);
        self::assertNull($board->coin('9b4e1170-b626-4854-a003-1fb5d6f51309'));
        self::assertNull($board->coin('not-an-id'));
    }

    #[Test]
    public function reportsProfitAndLossPerCoinAndPerCurrency(): void
    {
        $profitability = self::board(2000)->profitability();

        self::assertSame(
            [
                ['Britannia 1/2 oz Gold', 155000, 31097, -123903],
                ['Golden Eagle', 250000, 62207, -187793],
                ['Maple Leaf', 190000, 62194, -127806],
            ],
            \array_map(
                static fn (CoinProfitabilityDto $coin): array => [$coin->coinName, $coin->purchasePrice, $coin->marketValue, $coin->profitLoss],
                $profitability->coins,
            ),
        );
        self::assertCount(1, $profitability->byCurrency);
        $euro = $profitability->byCurrency[0];
        self::assertSame('EUR', $euro->currency);
        self::assertSame(595000, $euro->purchaseValue);
        self::assertSame(155498, $euro->marketValue);
        self::assertSame(-439502, $euro->profitLoss);
        self::assertEqualsWithDelta(-73.87, $euro->profitLossPercent, 0.005);
    }

    #[Test]
    public function aCoinTheMarketCannotPriceIsWorthNothing(): void
    {
        $coins = self::board(null)->coins();

        self::assertSame([0, 0, 0], \array_map(static fn (CoinDto $coin): int => $coin->marketValue, $coins));
    }

    #[Test]
    public function holdsTheGoldOfTheCollectionInPureGrams(): void
    {
        $holdings = self::board(2000)->holdings();

        self::assertCount(1, $holdings);
        $gold = $holdings[0];
        self::assertSame('gold', $gold->metal);
        self::assertSame('EUR', $gold->currency);
        self::assertSame(3, $gold->coins);
        self::assertEqualsWithDelta(77.748966, $gold->pureMetalWeight, 0.0000001);
        self::assertSame(595000, $gold->purchaseValue);
        self::assertSame(155498, $gold->marketValue);
        self::assertEqualsWithDelta(7652.9, $gold->averagePurchasePerGram, 0.1);
        self::assertSame(2000, $gold->currentPricePerGram);
        self::assertSame('test', $gold->priceSource);
    }

    #[Test]
    public function aPurityBelowPureCountsOnceNotTwice(): void
    {
        $coins = new InMemoryCoinRepository;
        $coins->save(CoinFixture::eagle());

        $coin = new InventoryBoard(coins: $coins, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory)->coins()[0];

        self::assertSame(22, $coin->karats);
        self::assertSame(62207, $coin->marketValue);
    }

    #[Test]
    public function holdingsAreKeptApartPerMetalAndCurrency(): void
    {
        $coins = new InMemoryCoinRepository;

        foreach (CoinFixture::all() as $coin) {
            $coins->save($coin);
        }

        $coins->save(self::silverCoin('USD'));
        $coins->save(self::silverCoin(currency: 'EUR', id: '3b7d3c3e-0f6a-4b8e-9d3a-0c1a2b3c4d5e'));

        $holdings = new InventoryBoard(coins: $coins, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory)->holdings();

        self::assertSame(
            [['gold', 'EUR', 3], ['silver', 'EUR', 1], ['silver', 'USD', 1]],
            \array_map(static fn (HoldingDto $holding): array => [$holding->metal, $holding->currency, $holding->coins], $holdings),
        );
    }

    #[Test]
    public function withoutAMarketThereIsNoCurrentPriceAndTheCoinsAreWorthNothing(): void
    {
        $gold = self::board(null)->holdings()[0];

        self::assertNull($gold->currentPricePerGram);
        self::assertNull($gold->priceSource);
        self::assertSame(0, $gold->marketValue);
        self::assertSame(595000, $gold->purchaseValue);
    }

    #[Test]
    public function anEmptyCollectionHoldsNothing(): void
    {
        $board = new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory);

        self::assertSame([], $board->holdings());
    }

    #[Test]
    public function chartsThePriceOfAGramAndItsChangeOverThePeriod(): void
    {
        $history = new FixedPriceHistory([new DailyPrice(day: '2026-11-15', pricePerGram: 100.0), new DailyPrice(day: '2026-12-15', pricePerGram: 110.0)]);

        $chart = new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: $history)
            ->priceChart(metal: 'gold', currency: 'EUR', period: '1m');

        self::assertTrue($chart->available);
        self::assertSame('1m', $chart->period);
        self::assertSame('test', $chart->source);
        self::assertSame(
            [['2026-11-15', 100.0], ['2026-12-15', 110.0]],
            \array_map(static fn (ChartPointDto $point): array => [$point->day, $point->pricePerGram], $chart->points),
        );
        self::assertEqualsWithDelta(10.0, $chart->changePercent, 0.0000001);
    }

    #[Test]
    public function aChartWithoutHistoryIsMarkedUnavailable(): void
    {
        $chart = new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory(null))
            ->priceChart(metal: 'platinum', currency: 'EUR', period: '1y');

        self::assertFalse($chart->available);
        self::assertSame([], $chart->points);
        self::assertNull($chart->changePercent);
        self::assertNull($chart->source);
    }

    #[Test]
    public function aSinglePointHasNoChange(): void
    {
        $history = new FixedPriceHistory([new DailyPrice(day: '2026-12-15', pricePerGram: 100.0)]);

        $chart = new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: $history)
            ->priceChart(metal: 'gold', currency: 'EUR', period: '1m');

        self::assertNull($chart->changePercent);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unknown(): iterable
    {
        yield 'metal' => ['tin', '1m'];
        yield 'period' => ['gold', '10y'];
    }

    #[Test]
    #[DataProvider('unknown')]
    public function refusesAMetalOrAPeriodItDoesNotKnow(string $metal, string $period): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory)
            ->priceChart(metal: $metal, currency: 'EUR', period: $period);
    }

    /**
     * Eagle: bought 2023-11-15 for 2500.00, nominal 1. Maple Leaf: 2023-10-20, 1900.00, nominal 50.
     * Britannia: 2023-12-01, 1550.00, nominal 50.
     *
     * @return iterable<string, array{CoinCriteria, list<string>}>
     */
    public static function criteria(): iterable
    {
        yield 'none' => [new CoinCriteria, ['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf']];
        yield 'bought from a day on, inclusive' => [new CoinCriteria(purchasedFrom: '2023-11-15'), ['Britannia 1/2 oz Gold', 'Golden Eagle']];
        yield 'bought up to a day, inclusive' => [new CoinCriteria(purchasedTo: '2023-10-20'), ['Maple Leaf']];
        yield 'bought in a period' => [new CoinCriteria(purchasedFrom: '2023-10-21', purchasedTo: '2023-11-30'), ['Golden Eagle']];
        yield 'at least a price, inclusive' => [new CoinCriteria(priceFrom: 190000), ['Golden Eagle', 'Maple Leaf']];
        yield 'at most a price, inclusive' => [new CoinCriteria(priceTo: 190000), ['Britannia 1/2 oz Gold', 'Maple Leaf']];
        yield 'in a price range' => [new CoinCriteria(priceFrom: 160000, priceTo: 200000), ['Maple Leaf']];
        yield 'one nominal' => [new CoinCriteria(nominal: 50), ['Britannia 1/2 oz Gold', 'Maple Leaf']];
        yield 'a nominal nobody has' => [new CoinCriteria(nominal: 7), []];
        yield 'all at once' => [new CoinCriteria(purchasedFrom: '2023-10-01', priceTo: 190000, nominal: 50), ['Britannia 1/2 oz Gold', 'Maple Leaf']];
    }

    /**
     * @param list<string> $names
     */
    #[Test]
    #[DataProvider('criteria')]
    public function listsOnlyTheCoinsThatMatch(CoinCriteria $criteria, array $names): void
    {
        $coins = self::board(2000)->coins($criteria);

        self::assertSame($names, \array_map(static fn (CoinDto $coin): string => $coin->name, $coins));
    }

    /**
     * Eagle (usa): issued 2023, bought 2023-11-15 for 2500.00, 31.10 g pure, worth 622.07, -75.1 %. Maple Leaf (australia): 2022, 2023-10-20,
     * 1900.00, 31.10 g, 621.94, -67.3 %. Britannia (unitedKingdom): 2024, 2023-12-01, 1550.00, 15.55 g, 310.97, -79.9 %.
     *
     * @return iterable<string, array{CoinOrder, bool, list<string>}>
     */
    public static function orders(): iterable
    {
        yield 'name' => [CoinOrder::Name, false, ['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf']];
        yield 'name, descending' => [CoinOrder::Name, true, ['Maple Leaf', 'Golden Eagle', 'Britannia 1/2 oz Gold']];
        yield 'year of issue' => [CoinOrder::Year, false, ['Maple Leaf', 'Golden Eagle', 'Britannia 1/2 oz Gold']];
        yield 'year of issue, descending' => [CoinOrder::Year, true, ['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf']];
        yield 'nominal, the tie in name order' => [CoinOrder::Nominal, false, ['Golden Eagle', 'Britannia 1/2 oz Gold', 'Maple Leaf']];
        yield 'nominal, descending, the tie still in name order' => [CoinOrder::Nominal, true, ['Britannia 1/2 oz Gold', 'Maple Leaf', 'Golden Eagle']];
        yield 'country code' => [CoinOrder::Country, false, ['Maple Leaf', 'Britannia 1/2 oz Gold', 'Golden Eagle']];
        yield 'pure metal, descending' => [CoinOrder::PureMetal, true, ['Golden Eagle', 'Maple Leaf', 'Britannia 1/2 oz Gold']];
        yield 'purchase date' => [CoinOrder::PurchaseDate, false, ['Maple Leaf', 'Golden Eagle', 'Britannia 1/2 oz Gold']];
        yield 'purchase price' => [CoinOrder::PurchasePrice, false, ['Britannia 1/2 oz Gold', 'Maple Leaf', 'Golden Eagle']];
        yield 'purchase price, descending' => [CoinOrder::PurchasePrice, true, ['Golden Eagle', 'Maple Leaf', 'Britannia 1/2 oz Gold']];
        yield 'value today' => [CoinOrder::MarketValue, false, ['Britannia 1/2 oz Gold', 'Maple Leaf', 'Golden Eagle']];
        yield 'change since the purchase' => [CoinOrder::Change, false, ['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf']];
        yield 'change since the purchase, descending' => [CoinOrder::Change, true, ['Maple Leaf', 'Golden Eagle', 'Britannia 1/2 oz Gold']];
    }

    /**
     * @param list<string> $names
     */
    #[Test]
    #[DataProvider('orders')]
    public function ordersTheCoins(CoinOrder $order, bool $descending, array $names): void
    {
        $coins = self::board(2000)->coins(order: $order, descending: $descending);

        self::assertSame($names, \array_map(static fn (CoinDto $coin): string => $coin->name, $coins));
    }

    #[Test]
    public function coinsThatTieKeepTheirNameOrderInEitherDirection(): void
    {
        $coins = new InMemoryCoinRepository;
        $coins->save(self::silverCoin(currency: 'EUR', id: '3b7d3c3e-0f6a-4b8e-9d3a-0c1a2b3c4d5e'));
        $coins->save(self::silverCoin(currency: 'USD', id: '9b4e1170-b626-4854-a003-1fb5d6f51309'));
        $coins->save(CoinFixture::eagle());
        $board = new InventoryBoard(coins: $coins, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory);

        $ids = static fn (bool $descending): array => \array_map(
            static fn (CoinDto $coin): string => \substr($coin->id, 0, 4),
            $board->coins(order: CoinOrder::Year, descending: $descending),
        );

        self::assertSame(['3b7d', '9b4e', '01a4'], \array_slice($ids(true), 0, 3), 'the two 2024 coins tie, id order, then the 2023 Eagle');
        self::assertSame(['01a4', '3b7d', '9b4e'], $ids(false));
    }

    #[Test]
    public function orderingAndFilteringWorkTogether(): void
    {
        $coins = self::board(2000)->coins(criteria: new CoinCriteria(nominal: 50), order: CoinOrder::PurchasePrice, descending: true);

        self::assertSame(['Maple Leaf', 'Britannia 1/2 oz Gold'], \array_map(static fn (CoinDto $coin): string => $coin->name, $coins));
    }

    #[Test]
    public function knowsTheNominalsOfTheCollection(): void
    {
        self::assertSame([1, 50], self::board(2000)->nominals());
        $empty = new InventoryBoard(coins: new InMemoryCoinRepository, prices: new FixedMetalPrices(2000), history: new FixedPriceHistory);

        self::assertSame([], $empty->nominals());
    }

    #[Test]
    public function aCriteriaWithNoBoundsIsEmpty(): void
    {
        self::assertTrue(new CoinCriteria()->isEmpty());
        self::assertFalse(new CoinCriteria(nominal: 1)->isEmpty());
        self::assertFalse(new CoinCriteria(priceFrom: 0)->isEmpty());
    }

    private static function silverCoin(string $currency, string $id = '9b4e1170-b626-4854-a003-1fb5d6f51309'): Coin
    {
        return new Coin(
            id: Id::fromString($id),
            name: 'Silver Maple Leaf',
            description: '',
            purchasePrice: Money::of(amount: 3000, currency: $currency),
            metal: Metal::Silver,
            weight: Weight::grams(31.1035),
            purity: Purity::percent(99.99),
            nominal: 5,
            country: Country::Canada,
            year: 2024,
            purchaseDate: new \DateTimeImmutable('2024-05-01'),
            version: Version::initial(),
        );
    }

    private static function board(?int $pureGoldPerGram): InventoryBoard
    {
        $coins = new InMemoryCoinRepository;

        foreach (CoinFixture::all() as $coin) {
            $coins->save($coin);
        }

        return new InventoryBoard(coins: $coins, prices: new FixedMetalPrices($pureGoldPerGram), history: new FixedPriceHistory);
    }
}

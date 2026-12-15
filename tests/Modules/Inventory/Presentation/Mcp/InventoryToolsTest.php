<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Mcp;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Modules\Inventory\Presentation\Mcp\InventoryTools;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class InventoryToolsTest extends RedisWebTestCase
{
    #[Test]
    public function listsAndPricesTheCoins(): void
    {
        $this->storeFixtures();

        $coins = $this->tools()->listCoins()['coins'];

        self::assertSame(['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf'], \array_column($coins, 'name'));
        self::assertSame(['310.97', '622.07', '621.94'], \array_column($coins, 'marketMetalPriceValue'));
    }

    #[Test]
    public function reportsTheProfitability(): void
    {
        $this->storeFixtures();

        $summary = $this->tools()->profitability()['summary']['byCurrency'];

        self::assertSame('-4395.02', $summary['EUR']['profitLossValue'] ?? null);
    }

    #[Test]
    public function placesACoin(): void
    {
        $result = $this->tools()->placeCoin(
            name: 'Maple Leaf',
            description: 'Canadian gold',
            purchasePrice: 289600,
            purchaseCurrency: 'EUR',
            metal: 'gold',
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: 'canada',
            year: 2021,
            purchaseDate: '2025-01-02',
        );

        self::assertSame('created', $result['status']);
        self::assertSame('2896.00', $result['coin']['purchasePrice'] ?? null);
        self::assertCount(1, $this->repository()->all());
    }

    #[Test]
    public function answersViolationsInsteadOfPlacingAnInvalidCoin(): void
    {
        $result = $this->tools()->placeCoin(
            name: '',
            description: 'Canadian gold',
            purchasePrice: 289600,
            purchaseCurrency: 'EUR',
            metal: 'gold',
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: 'narnia',
            year: 2021,
            purchaseDate: '2025-01-02',
        );

        self::assertSame('invalid', $result['status']);
        self::assertSame(['name', 'country'], \array_column($result['violations'] ?? [], 'field'));
        self::assertSame([], $this->repository()->all());
    }

    #[Test]
    public function updatesAndRemovesACoinUnderItsVersion(): void
    {
        $this->repository()->save(CoinFixture::eagle());
        $arguments = [
            'id' => CoinFixture::EAGLE,
            'name' => 'Golden Eagle 2023',
            'description' => 'A stunning gold coin from the USA',
            'purchasePrice' => 250000,
            'purchaseCurrency' => 'EUR',
            'metal' => 'gold',
            'weight' => 33.93,
            'purity' => 91.67,
            'nominal' => 1,
            'country' => 'usa',
            'year' => 2023,
            'purchaseDate' => '2023-11-15',
        ];

        self::assertSame('conflict', $this->tools()->updateCoin(...$arguments, version: 9)['status']);
        $updated = $this->tools()->updateCoin(...$arguments, version: 1);
        self::assertSame('updated', $updated['status']);
        self::assertSame(2, $updated['coin']['version'] ?? null);
        self::assertSame('conflict', $this->tools()->removeCoin(id: CoinFixture::EAGLE, version: 1)['status']);
        self::assertSame('removed', $this->tools()->removeCoin(id: CoinFixture::EAGLE, version: 2)['status']);
        self::assertSame('not_found', $this->tools()->removeCoin(CoinFixture::EAGLE)['status']);
    }

    private function tools(): InventoryTools
    {
        $tools = self::getContainer()->get(InventoryTools::class);
        self::assertInstanceOf(InventoryTools::class, $tools);

        return $tools;
    }

    private function storeFixtures(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }
    }

    private function repository(): CoinRepository
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);

        return $repository;
    }
}

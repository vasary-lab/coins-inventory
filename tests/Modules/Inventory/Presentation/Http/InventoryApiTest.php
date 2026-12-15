<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class InventoryApiTest extends RedisWebTestCase
{
    private const array EAGLE = [
        'name' => 'American Eagle',
        'description' => 'American Gold Eagle 1 oz',
        'purchasePrice' => 286200,
        'purchaseCurrency' => 'USD',
        'metal' => 'gold',
        'weight' => 31.1,
        'purity' => 91.67,
        'nominal' => 50,
        'country' => 'usa',
        'year' => 2025,
        'purchaseDate' => '2025-03-10',
    ];

    #[Test]
    public function placesACoin(): void
    {
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE);

        self::assertResponseStatusCodeSame(expectedCode: 201);
        $coin = $this->json();
        self::assertIsString($coin['id']);
        self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $coin['id']);
        unset($coin['id']);
        self::assertSame(
            [
                'name' => 'American Eagle',
                'description' => 'American Gold Eagle 1 oz',
                'purchasePrice' => '2862.00',
                'purchaseCurrency' => 'USD',
                'metal' => 'gold',
                'weight' => 31.1,
                'purity' => 91.67,
                'nominal' => 50,
                'country' => 'usa',
                'year' => 2025,
                'purchaseDate' => '2025-03-10T00:00:00+00:00',
                'karats' => 22,
                'pureMetalWeight' => 28.509370000000004,
                'marketMetalPriceValue' => '570.19',
                'version' => 1,
            ],
            $coin,
        );
    }

    #[Test]
    public function placesASilverCoin(): void
    {
        $this->client->jsonRequest(
            method: 'POST',
            uri: '/api/inventory',
            parameters: ['name' => 'Silver Maple Leaf', 'metal' => 'silver', 'purity' => 99.99] + self::EAGLE,
        );

        self::assertResponseStatusCodeSame(expectedCode: 201);
        self::assertSame('silver', $this->json()['metal'] ?? null);
    }

    #[Test]
    public function aRetryWithTheSameIdempotencyKeyPlacesOneCoin(): void
    {
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE, server: ['HTTP_IDEMPOTENCY_KEY' => 'order-2026-12-15-1']);
        $first = $this->json();
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE, server: ['HTTP_IDEMPOTENCY_KEY' => 'order-2026-12-15-1']);

        self::assertResponseStatusCodeSame(expectedCode: 201);
        self::assertSame($first['id'] ?? null, $this->json()['id'] ?? 'other');
        self::assertCount(1, $this->repository()->all());
    }

    #[Test]
    public function anotherKeyOrNoKeyPlacesAnotherCoin(): void
    {
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE, server: ['HTTP_IDEMPOTENCY_KEY' => 'one']);
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE, server: ['HTTP_IDEMPOTENCY_KEY' => 'two']);
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE);
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE);

        self::assertCount(4, $this->repository()->all());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badKeys(): iterable
    {
        yield 'with a space' => ['not a token'];
        yield 'too long' => [\str_repeat('k', 129)];
        yield 'blank' => [' '];
    }

    #[Test]
    #[DataProvider('badKeys')]
    public function anIdempotencyKeyThatIsNotATokenIsRefused(string $key): void
    {
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: self::EAGLE, server: ['HTTP_IDEMPOTENCY_KEY' => $key]);

        self::assertResponseStatusCodeSame(expectedCode: 400);
        self::assertSame([], $this->repository()->all());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function invalidCoins(): iterable
    {
        yield 'no name' => [['name' => ''] + self::EAGLE, 'name'];
        yield 'missing name' => [\array_diff_key(self::EAGLE, ['name' => true]), 'name'];
        yield 'unknown metal' => [['metal' => 'tin'] + self::EAGLE, 'metal'];
        yield 'unknown country' => [['country' => 'atlantis'] + self::EAGLE, 'country'];
        yield 'not a currency' => [['purchaseCurrency' => 'XYZ'] + self::EAGLE, 'purchaseCurrency'];
        yield 'free' => [['purchasePrice' => 0] + self::EAGLE, 'purchasePrice'];
        yield 'too pure' => [['purity' => 100.0] + self::EAGLE, 'purity'];
        yield 'not a date' => [['purchaseDate' => '10.03.2025'] + self::EAGLE, 'purchaseDate'];
        yield 'minted in the future' => [['year' => (int)\date('Y') + 2] + self::EAGLE, 'year'];
    }

    /**
     * @param array<string, mixed> $coin
     */
    #[Test]
    #[DataProvider('invalidCoins')]
    public function refusesAnInvalidCoinAndNamesTheField(array $coin, string $field): void
    {
        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: $coin);

        self::assertResponseStatusCodeSame(expectedCode: 422);
        $violations = $this->json()['violations'] ?? null;
        self::assertIsArray($violations);
        self::assertContains($field, \array_column($violations, 'propertyPath'));
        self::assertSame([], $this->repository()->all());
    }

    #[Test]
    public function listsTheCoinsAtTodaysMarket(): void
    {
        $this->storeFixtures();

        $this->client->request(method: 'GET', uri: '/api/inventory');

        self::assertResponseIsSuccessful();
        $coins = $this->json();
        self::assertSame(
            [
                [CoinFixture::BRITANNIA, 'Britannia 1/2 oz Gold', '1550.00', '310.97'],
                [CoinFixture::EAGLE, 'Golden Eagle', '2500.00', '622.07'],
                [CoinFixture::MAPLE_LEAF, 'Maple Leaf', '1900.00', '621.94'],
            ],
            \array_map(
                static fn (mixed $coin): array => \is_array($coin)
                    ? [$coin['id'], $coin['name'], $coin['purchasePrice'], $coin['marketMetalPriceValue']]
                    : [],
                $coins,
            ),
        );
    }

    #[Test]
    public function reportsTheProfitability(): void
    {
        $this->storeFixtures();

        $this->client->request(method: 'GET', uri: '/api/inventory/profitability');

        self::assertResponseIsSuccessful();
        self::assertSame(
            [
                'coins' => [
                    [
                        'coinId' => CoinFixture::BRITANNIA,
                        'coinName' => 'Britannia 1/2 oz Gold',
                        'currency' => 'EUR',
                        'isProfitable' => false,
                        'marketMetalPriceValue' => '310.97',
                        'profitLossPercent' => '-79.94',
                        'profitLossValue' => '-1239.03',
                        'purchasePrice' => '1550.00',
                    ],
                    [
                        'coinId' => CoinFixture::EAGLE,
                        'coinName' => 'Golden Eagle',
                        'currency' => 'EUR',
                        'isProfitable' => false,
                        'marketMetalPriceValue' => '622.07',
                        'profitLossPercent' => '-75.12',
                        'profitLossValue' => '-1877.93',
                        'purchasePrice' => '2500.00',
                    ],
                    [
                        'coinId' => CoinFixture::MAPLE_LEAF,
                        'coinName' => 'Maple Leaf',
                        'currency' => 'EUR',
                        'isProfitable' => false,
                        'marketMetalPriceValue' => '621.94',
                        'profitLossPercent' => '-67.27',
                        'profitLossValue' => '-1278.06',
                        'purchasePrice' => '1900.00',
                    ],
                ],
                'summary' => [
                    'byCurrency' => [
                        'EUR' => [
                            'isProfitable' => false,
                            'marketValue' => '1554.98',
                            'profitLossPercent' => '-73.87',
                            'profitLossValue' => '-4395.02',
                            'purchaseValue' => '5950.00',
                        ],
                    ],
                ],
            ],
            $this->json(),
        );
    }

    #[Test]
    public function aMarketOutageLeavesTheListReadable(): void
    {
        $this->storeFixtures();
        $this->xaus()->goDown();

        $this->client->request(method: 'GET', uri: '/api/inventory');

        self::assertResponseIsSuccessful();
        self::assertSame(['0.00', '0.00', '0.00'], \array_column($this->json(), 'marketMetalPriceValue'));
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

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class CoinApiChangesTest extends RedisWebTestCase
{
    private const array EAGLE = [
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

    #[Test]
    public function showsOneCoinWithItsVersionAsETag(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->client->request(method: 'GET', uri: '/api/inventory/' . CoinFixture::EAGLE);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame(headerName: 'ETag', expectedValue: '"1"');
        self::assertSame('Golden Eagle', $this->json()['name'] ?? null);
    }

    #[Test]
    public function updatesUnderTheReadVersion(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->client->jsonRequest(method: 'PUT', uri: '/api/inventory/' . CoinFixture::EAGLE, parameters: self::EAGLE, server: ['HTTP_IF_MATCH' => '"1"']);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame(headerName: 'ETag', expectedValue: '"2"');
        self::assertSame('Golden Eagle 2023', $this->json()['name'] ?? null);
    }

    #[Test]
    public function anOutdatedIfMatchIsRefused(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->client->jsonRequest(method: 'PUT', uri: '/api/inventory/' . CoinFixture::EAGLE, parameters: self::EAGLE, server: ['HTTP_IF_MATCH' => '"7"']);

        self::assertResponseStatusCodeSame(expectedCode: 412);
        self::assertSame('Golden Eagle', $this->repository()->get(CoinFixture::eagle()->id)?->name);
    }

    #[Test]
    public function anUnknownCoinIsNotFound(): void
    {
        $this->client->jsonRequest(method: 'PUT', uri: '/api/inventory/9b4e1170-b626-4854-a003-1fb5d6f51309', parameters: self::EAGLE);
        self::assertResponseStatusCodeSame(expectedCode: 404);

        $this->client->request(method: 'DELETE', uri: '/api/inventory/9b4e1170-b626-4854-a003-1fb5d6f51309');
        self::assertResponseStatusCodeSame(expectedCode: 404);

        $this->client->request(method: 'GET', uri: '/api/inventory/9b4e1170-b626-4854-a003-1fb5d6f51309');
        self::assertResponseStatusCodeSame(expectedCode: 404);
    }

    #[Test]
    public function removesACoin(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->client->request(method: 'DELETE', uri: '/api/inventory/' . CoinFixture::EAGLE, server: ['HTTP_IF_MATCH' => '"2"']);
        self::assertResponseStatusCodeSame(expectedCode: 412);

        $this->client->request(method: 'DELETE', uri: '/api/inventory/' . CoinFixture::EAGLE, server: ['HTTP_IF_MATCH' => '"1"']);
        self::assertResponseStatusCodeSame(expectedCode: 204);
        self::assertSame([], $this->repository()->all());
    }

    private function repository(): CoinRepository
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);

        return $repository;
    }
}

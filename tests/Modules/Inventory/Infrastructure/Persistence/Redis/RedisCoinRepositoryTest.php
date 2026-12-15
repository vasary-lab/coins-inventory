<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Infrastructure\Persistence\Redis;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Modules\Inventory\Infrastructure\Persistence\Redis\RedisCoinRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Version;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class RedisCoinRepositoryTest extends RedisWebTestCase
{
    #[Test]
    public function savesReadsAndRemovesCoins(): void
    {
        $repository = $this->repository();

        foreach (CoinFixture::all() as $coin) {
            $repository->save($coin);
        }

        $eagle = $repository->get(CoinFixture::eagle()->id);
        self::assertNotNull($eagle);
        self::assertEquals(CoinFixture::eagle(Version::fromInt(1)), $eagle);
        self::assertCount(3, $repository->all());

        $repository->remove($eagle);

        self::assertNull($repository->get(CoinFixture::eagle()->id));
        self::assertCount(2, $repository->all());
    }

    #[Test]
    public function aSaveUnderAnOutdatedVersionOverwritesNothing(): void
    {
        $repository = $this->repository();
        $repository->save(CoinFixture::eagle());
        $loaded = $repository->get(CoinFixture::eagle()->id);
        self::assertNotNull($loaded);
        $repository->save($loaded);

        try {
            $repository->save($loaded);
            self::fail('The outdated save went through');
        } catch (ConcurrencyConflict) {
            self::assertSame(2, $repository->get(CoinFixture::eagle()->id)?->version->value);
        }
    }

    #[Test]
    public function aNewCoinCannotTakeAStoredId(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->expectException(ConcurrencyConflict::class);

        $this->repository()->save(CoinFixture::eagle());
    }

    #[Test]
    public function anOutdatedVersionIsNotRemoved(): void
    {
        $repository = $this->repository();
        $repository->save(CoinFixture::eagle());
        $loaded = $repository->get(CoinFixture::eagle()->id);
        self::assertNotNull($loaded);
        $repository->save($loaded);

        $this->expectException(ConcurrencyConflict::class);

        $repository->remove($loaded);
    }

    #[Test]
    public function aCoinStoredBeforeVersionsCountsAsVersionOne(): void
    {
        $legacy = '{"id":"02b7de8f-8e45-5c11-82bc-b38ecf671a55","name":"Maple Leaf","description":"",'
            . '"purchase_price":"1900.00","purchase_currency":"EUR","metal":"gold","weight":31.1,"purity":99.99,'
            . '"nominal":50,"country":"australia","year":2022,"purchase_date":"2023-10-20T09:45:00+02:00",'
            . '"created_at":"2025-02-01T10:00:00+00:00"}';
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->redis()->set('coin:' . CoinFixture::MAPLE_LEAF, $legacy);
        $loaded = $this->repository()->get(CoinFixture::mapleLeaf()->id);
        self::assertNotNull($loaded);

        $this->repository()->save($loaded);

        self::assertSame(2, $this->repository()->get(CoinFixture::mapleLeaf()->id)?->version->value);
    }

    #[Test]
    public function keepsTheKeysOfTheStoredCoins(): void
    {
        $this->repository()->save(CoinFixture::mapleLeaf());

        self::assertSame(['inventory:coin:' . CoinFixture::MAPLE_LEAF], $this->redis()->keys('*'));
    }

    #[Test]
    public function seesOnlyCoins(): void
    {
        $this->repository()->save(CoinFixture::mapleLeaf());
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->redis()->set('lock:something', 'x');

        self::assertCount(1, $this->repository()->all());
    }

    #[Test]
    public function anUnreadableCoinIsReportedNotSkipped(): void
    {
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->redis()->set('coin:' . CoinFixture::EAGLE, '{"id": "broken"}');

        $this->expectException(\UnexpectedValueException::class);

        $this->repository()->all();
    }

    private function repository(): CoinRepository
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(RedisCoinRepository::class, $repository);

        return $repository;
    }
}

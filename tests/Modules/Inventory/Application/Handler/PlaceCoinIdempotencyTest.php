<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinBuilder;
use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Handler\PlaceCoinHandler;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use App\Tests\Modules\Inventory\Fixture\InMemoryPlacementLog;
use App\Tests\Modules\Inventory\Fixture\RecordingMutex;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PlaceCoinIdempotencyTest extends TestCase
{
    private InMemoryCoinRepository $coins;

    private InMemoryPlacementLog $log;

    private RecordingMutex $mutex;

    private PlaceCoinHandler $handler;

    #[Test]
    public function theSameRequestSentAgainPlacesNothingAndAnswersWithTheFirstCoin(): void
    {
        $first = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:abc'));
        $again = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:abc'));

        self::assertSame((string)$first, (string)$again);
        self::assertCount(1, $this->coins->all());
        self::assertSame(['inventory.place.' . \sha1('form:abc'), 'inventory.place.' . \sha1('form:abc')], $this->mutex->keys);
    }

    #[Test]
    public function twoCoinsThatAreAlikeAreTwoRequestsAndTwoCoins(): void
    {
        $first = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:one'));
        $second = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:two'));

        self::assertNotSame((string)$first, (string)$second);
        self::assertCount(2, $this->coins->all());
    }

    #[Test]
    public function withoutARequestIdNothingIsRecognised(): void
    {
        ($this->handler)(new PlaceCoin(self::details()));
        ($this->handler)(new PlaceCoin(self::details()));

        self::assertCount(2, $this->coins->all());
        self::assertSame([], $this->log->remembered);
    }

    #[Test]
    public function aCoinRemovedSinceIsPlacedAgain(): void
    {
        $first = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:abc'));
        $coin = $this->coins->get($first);
        self::assertNotNull($coin);
        $this->coins->remove($coin);

        $second = ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:abc'));

        self::assertNotSame((string)$first, (string)$second);
        self::assertCount(1, $this->coins->all());
    }

    #[Test]
    public function anInvalidCoinIsNotRemembered(): void
    {
        try {
            ($this->handler)(new PlaceCoin(coin: self::details(metal: 'tin'), requestId: 'form:abc'));
            self::fail('A coin of tin was placed');
        } catch (\InvalidArgumentException) {
            self::assertSame([], $this->log->remembered);
        }

        ($this->handler)(new PlaceCoin(coin: self::details(), requestId: 'form:abc'));

        self::assertCount(1, $this->coins->all(), 'the corrected coin is placed under the same request id');
    }

    protected function setUp(): void
    {
        $this->coins = new InMemoryCoinRepository;
        $this->log = new InMemoryPlacementLog;
        $this->mutex = new RecordingMutex;
        $this->handler = new PlaceCoinHandler(
            coins: $this->coins,
            ids: new UuidV7IdGenerator,
            builder: new CoinBuilder,
            log: $this->log,
            mutex: $this->mutex,
        );
    }

    private static function details(string $metal = 'gold'): CoinDetails
    {
        return new CoinDetails(
            name: 'Britannia 2025',
            description: 'Investment gold coin',
            purchasePrice: 276500,
            purchaseCurrency: 'EUR',
            metal: $metal,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: 'unitedKingdom',
            year: 2025,
            purchaseDate: '2025-01-16',
        );
    }
}

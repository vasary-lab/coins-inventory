<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinBuilder;
use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Application\Command\RemoveCoin;
use App\Modules\Inventory\Application\Command\UpdateCoin;
use App\Modules\Inventory\Application\Handler\RemoveCoinHandler;
use App\Modules\Inventory\Application\Handler\UpdateCoinHandler;
use App\Shared\Domain\ConcurrencyConflict;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UpdateAndRemoveCoinHandlerTest extends TestCase
{
    private InMemoryCoinRepository $coins;

    #[Test]
    public function updatesTheCoinUnderItsIdAndBumpsTheVersion(): void
    {
        new UpdateCoinHandler(coins: $this->coins, builder: new CoinBuilder)(
            new UpdateCoin(id: CoinFixture::EAGLE, coin: self::details(name: 'Golden Eagle 2023'), expectedVersion: 1),
        );

        $coin = $this->coins->get(CoinFixture::eagle()->id);
        self::assertSame('Golden Eagle 2023', $coin?->name);
        self::assertSame(2, $coin->version->value);
    }

    #[Test]
    public function anOutdatedVersionChangesNothing(): void
    {
        try {
            new UpdateCoinHandler(coins: $this->coins, builder: new CoinBuilder)(
                new UpdateCoin(id: CoinFixture::EAGLE, coin: self::details(name: 'Too late'), expectedVersion: 0),
            );
            self::fail('The outdated update went through');
        } catch (ConcurrencyConflict) {
            self::assertSame('Golden Eagle', $this->coins->get(CoinFixture::eagle()->id)?->name);
        }
    }

    #[Test]
    public function withoutAnExpectedVersionTheUpdateIsNotChecked(): void
    {
        new UpdateCoinHandler(coins: $this->coins, builder: new CoinBuilder)(
            new UpdateCoin(id: CoinFixture::EAGLE, coin: self::details(name: 'Unchecked')),
        );

        self::assertSame('Unchecked', $this->coins->get(CoinFixture::eagle()->id)?->name);
    }

    #[Test]
    public function anUnknownCoinIsNotFound(): void
    {
        $this->expectException(CoinNotFound::class);

        new UpdateCoinHandler(coins: $this->coins, builder: new CoinBuilder)(
            new UpdateCoin(id: '9b4e1170-b626-4854-a003-1fb5d6f51309', coin: self::details(name: 'x')),
        );
    }

    #[Test]
    public function removesTheCoin(): void
    {
        new RemoveCoinHandler($this->coins)(new RemoveCoin(id: CoinFixture::EAGLE, expectedVersion: 1));

        self::assertNull($this->coins->get(CoinFixture::eagle()->id));
    }

    #[Test]
    public function anOutdatedVersionIsNotRemoved(): void
    {
        $this->expectException(ConcurrencyConflict::class);

        new RemoveCoinHandler($this->coins)(new RemoveCoin(id: CoinFixture::EAGLE, expectedVersion: 5));
    }

    #[Test]
    public function aMalformedIdIsNotFound(): void
    {
        $this->expectException(CoinNotFound::class);

        new RemoveCoinHandler($this->coins)(new RemoveCoin('not-an-id'));
    }

    protected function setUp(): void
    {
        $this->coins = new InMemoryCoinRepository;
        $this->coins->save(CoinFixture::eagle());
    }

    private static function details(string $name): CoinDetails
    {
        return new CoinDetails(
            name: $name,
            description: 'A stunning gold coin from the USA',
            purchasePrice: 250000,
            purchaseCurrency: 'EUR',
            metal: 'gold',
            weight: 33.93,
            purity: 91.67,
            nominal: 1,
            country: 'usa',
            year: 2023,
            purchaseDate: '2023-11-15T14:30:00+02:00',
        );
    }
}

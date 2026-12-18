<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\Handler\SeedInventoryHandler;
use App\Modules\Inventory\Application\PreviewCollection;
use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SeedInventoryHandlerTest extends TestCase
{
    #[Test]
    public function replacesTheStoredCoinsWithThePreviewCollection(): void
    {
        $coins = new InMemoryCoinRepository;
        $coins->save(CoinFixture::eagle());

        $count = new SeedInventoryHandler(coins: $coins, collection: new PreviewCollection)();

        self::assertGreaterThanOrEqual(50, $count);
        self::assertLessThanOrEqual(75, $count);
        self::assertCount($count, $coins->all());
        self::assertNull($coins->get(CoinFixture::eagle()->id));
    }

    #[Test]
    public function thePreviewCollectionIsVariedAndRepeatable(): void
    {
        $coins = \iterator_to_array(new PreviewCollection()->coins(), false);
        $again = \iterator_to_array(new PreviewCollection()->coins(), false);

        self::assertCount(\count($coins), \array_unique(\array_map(static fn (Coin $coin): string => (string)$coin->id, $coins)));
        self::assertEquals($coins, $again);
        self::assertEqualsCanonicalizing(
            [Metal::Gold, Metal::Silver, Metal::Platinum],
            \array_values(\array_unique(\array_map(static fn (Coin $coin): Metal => $coin->metal, $coins), \SORT_REGULAR)),
        );
        self::assertGreaterThanOrEqual(5, \count(\array_unique(\array_map(static fn (Coin $coin): string => $coin->country->value, $coins))));
    }

    #[Test]
    public function everyCoinWasBoughtNotBeforeItsYear(): void
    {
        foreach (new PreviewCollection()->coins() as $coin) {
            self::assertGreaterThanOrEqual($coin->year, (int)$coin->purchaseDate->format('Y'), $coin->name);
            self::assertGreaterThan(0, $coin->purchasePrice->amount, $coin->name);
        }
    }
}

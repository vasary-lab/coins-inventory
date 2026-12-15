<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\Handler\RestoreInventoryHandler;
use App\Modules\Inventory\Application\PreparedCollection;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Modules\Inventory\Fixture\InMemoryCoinRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RestoreInventoryHandlerTest extends TestCase
{
    #[Test]
    public function replacesTheStoredCoinsWithThePreparedCollection(): void
    {
        $coins = new InMemoryCoinRepository;
        $coins->save(CoinFixture::eagle());

        $count = new RestoreInventoryHandler(coins: $coins, collection: new PreparedCollection)();

        self::assertSame(16, $count);
        self::assertCount(16, $coins->all());
        self::assertNull($coins->get(CoinFixture::eagle()->id));
    }

    #[Test]
    public function thePreparedCollectionIsTheRecordedOne(): void
    {
        $coins = \iterator_to_array(new PreparedCollection()->coins(), false);
        $purchaseTotal = \array_sum(\array_map(static fn ($coin): int => $coin->purchasePrice->amount, $coins));

        self::assertCount(16, $coins);
        self::assertSame(16, \count(\array_unique(\array_map(static fn ($coin): string => (string)$coin->id, $coins))));
        self::assertSame(4154800, $purchaseTotal);
    }
}

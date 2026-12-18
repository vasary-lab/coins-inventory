<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\PreviewCollection;
use App\Modules\Inventory\Domain\Repository\CoinRepository;

/**
 * Replaces every stored coin with the generated preview collection.
 */
final readonly class SeedInventoryHandler
{
    public function __construct(private CoinRepository $coins, private PreviewCollection $collection)
    {
    }

    /**
     * @return int number of coins in the seeded inventory
     * @throws \App\Shared\Domain\ConcurrencyConflict when a coin changes while the inventory is seeded
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     * @throws \UnexpectedValueException
     * @throws \ValueError
     */
    public function __invoke(): int
    {
        foreach ($this->coins->all() as $coin) {
            $this->coins->remove($coin);
        }

        $count = 0;

        foreach ($this->collection->coins() as $coin) {
            $this->coins->save($coin);
            ++$count;
        }

        return $count;
    }
}

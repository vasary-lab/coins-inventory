<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\PreparedCollection;
use App\Modules\Inventory\Domain\Repository\CoinRepository;

/**
 * Replaces every stored coin with the prepared collection.
 */
final readonly class RestoreInventoryHandler
{
    public function __construct(private CoinRepository $coins, private PreparedCollection $collection)
    {
    }

    /**
     * @return int number of coins in the restored inventory
     * @throws \App\Shared\Domain\ConcurrencyConflict when a coin changes while the inventory is restored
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

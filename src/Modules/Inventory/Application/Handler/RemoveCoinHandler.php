<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\RemoveCoin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;

final readonly class RemoveCoinHandler
{
    public function __construct(private CoinRepository $coins)
    {
    }

    /**
     * @throws \App\Shared\Domain\ConcurrencyConflict when the coin changed since the expected version, or meanwhile
     * @throws CoinNotFound
     * @throws \UnexpectedValueException when the stored coin cannot be read
     */
    public function __invoke(RemoveCoin $command): void
    {
        $this->coins->remove(StoredCoin::of(coins: $this->coins, id: $command->id, expectedVersion: $command->expectedVersion));
    }
}

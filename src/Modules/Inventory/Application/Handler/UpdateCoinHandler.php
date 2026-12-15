<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinBuilder;
use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\UpdateCoin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;

final readonly class UpdateCoinHandler
{
    public function __construct(private CoinRepository $coins, private CoinBuilder $builder)
    {
    }

    /**
     * @throws \App\Shared\Domain\ConcurrencyConflict when the coin changed since the expected version, or while saving
     * @throws CoinNotFound
     * @throws \InvalidArgumentException when the command does not describe a valid coin
     * @throws \UnexpectedValueException when the stored coin cannot be read
     */
    public function __invoke(UpdateCoin $command): void
    {
        $stored = StoredCoin::of(coins: $this->coins, id: $command->id, expectedVersion: $command->expectedVersion);

        $this->coins->save($this->builder->build(id: $stored->id, details: $command->coin, version: $stored->version));
    }
}

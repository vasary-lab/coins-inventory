<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\Repository;

use App\Modules\Inventory\Domain\Coin;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;

interface CoinRepository
{
    /**
     * Stores the coin under its version: a new coin (version 0) only if its id is free, a loaded one only if nobody
     * saved it since it was loaded. The stored version goes one up.
     *
     * @throws ConcurrencyConflict
     */
    public function save(Coin $coin): void;

    /**
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function get(Id $id): ?Coin;

    /**
     * @return list<Coin>
     * @throws \UnexpectedValueException when a stored coin cannot be read
     */
    public function all(): array;

    /**
     * Removes the coin if nobody saved it since it was loaded.
     *
     * @throws ConcurrencyConflict
     */
    public function remove(Coin $coin): void;
}

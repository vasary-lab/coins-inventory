<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;

/**
 * Loads the coin a command names, and holds the command to the version its sender saw.
 */
final readonly class StoredCoin
{
    /**
     * @throws CoinNotFound
     * @throws ConcurrencyConflict when the stored version is not the expected one
     * @throws \UnexpectedValueException when the stored coin cannot be read
     */
    public static function of(CoinRepository $coins, string $id, ?int $expectedVersion): Coin
    {
        try {
            $coin = $coins->get(Id::fromString($id));
        } catch (\InvalidArgumentException) {
            throw new CoinNotFound($id);
        }

        if (null === $coin) {
            throw new CoinNotFound($id);
        }

        if (null !== $expectedVersion && $expectedVersion !== $coin->version->value) {
            throw new ConcurrencyConflict($coin->id);
        }

        return $coin;
    }
}

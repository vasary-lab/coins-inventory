<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;
use App\Shared\Domain\Version;

/**
 * Keeps coins in memory with the same version rules as the Redis repository.
 */
final class InMemoryCoinRepository implements CoinRepository
{
    /**
     * @var array<string, Coin>
     */
    private array $coins = [];

    /**
     * @throws ConcurrencyConflict
     * @throws \LogicException
     */
    public function save(Coin $coin): void
    {
        $stored = $this->coins[(string)$coin->id] ?? null;

        if (null === $stored ? !$coin->version->isInitial() : !$stored->version->equals($coin->version)) {
            throw new ConcurrencyConflict($coin->id);
        }

        $this->coins[(string)$coin->id] = self::withVersion(coin: $coin, version: $coin->version->next());
    }

    public function get(Id $id): ?Coin
    {
        return $this->coins[(string)$id] ?? null;
    }

    /**
     * @return list<Coin>
     */
    public function all(): array
    {
        return \array_values($this->coins);
    }

    /**
     * @throws ConcurrencyConflict
     */
    public function remove(Coin $coin): void
    {
        $stored = $this->coins[(string)$coin->id] ?? null;

        if (null === $stored || !$stored->version->equals($coin->version)) {
            throw new ConcurrencyConflict($coin->id);
        }

        unset($this->coins[(string)$coin->id]);
    }

    /**
     * The coin was valid already; only its version changes.
     *
     * @throws \LogicException
     */
    private static function withVersion(Coin $coin, Version $version): Coin
    {
        try {
            return new Coin(
                id: $coin->id,
                name: $coin->name,
                description: $coin->description,
                purchasePrice: $coin->purchasePrice,
                metal: $coin->metal,
                weight: $coin->weight,
                purity: $coin->purity,
                nominal: $coin->nominal,
                country: $coin->country,
                year: $coin->year,
                purchaseDate: $coin->purchaseDate,
                version: $version,
            );
        } catch (\InvalidArgumentException $exception) {
            throw new \LogicException(message: 'A stored coin became invalid', previous: $exception);
        }
    }
}

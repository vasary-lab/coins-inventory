<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\Coin;

/**
 * The collection for preview environments: inventory:seed replaces the stored inventory with it. It is read from
 * `Resources/data/preview-collection.json`, a fixed list of 59 coins, so every run yields the same inventory. Only real
 * investment coins are listed, with their real weight, fineness, face value and minting years: a 1 oz American Eagle
 * and Krugerrand are 33.93 g of 22-karat gold (91.67 %), a 1 oz Maple Leaf, Buffalo, Kangaroo and Britannia 2024 on
 * 31.1035 g of 24-karat gold, silver bullion is 99.9 % to 99.99 % and platinum 99.95 %. Prices are indicative (pure
 * metal plus a dealer premium), not history.
 */
final readonly class PreviewCollection
{
    /**
     * @return \Generator<int, Coin>
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     * @throws \ValueError
     */
    public function coins(): \Generator
    {
        yield from CoinFile::read('preview-collection.json');
    }
}

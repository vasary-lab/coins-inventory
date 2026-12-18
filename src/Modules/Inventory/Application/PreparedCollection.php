<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\Coin;

/**
 * The collection as it was recorded by hand: inventory:restore replaces the stored inventory with it. It is read from
 * `Resources/data/prepared-collection.json` (16 coins). Weight is the weight of the whole coin and purity the share of
 * gold in it: 1 oz American Eagle and Krugerrand are 33.93 g of 22-karat gold (91.67 %), which holds the 31.1035 g of
 * pure gold; Maple Leaf, Buffalo, Kangaroo and Britannia 2024 on are 24-karat.
 */
final readonly class PreparedCollection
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
        yield from CoinFile::read('prepared-collection.json');
    }
}

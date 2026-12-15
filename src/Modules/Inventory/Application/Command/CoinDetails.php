<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Command;

/**
 * What a coin is, as a command carries it: the fields a person enters.
 */
final readonly class CoinDetails
{
    /**
     * @param int $purchasePrice minor units: 286200 is 2862.00
     * @param string $purchaseDate any date PHP can parse, e.g. 2025-03-10 or 2025-03-10T12:00:00+02:00
     */
    public function __construct(
        public string $name,
        public string $description,
        public int $purchasePrice,
        public string $purchaseCurrency,
        public string $metal,
        public float $weight,
        public float $purity,
        public int $nominal,
        public string $country,
        public int $year,
        public string $purchaseDate,
    ) {
    }
}

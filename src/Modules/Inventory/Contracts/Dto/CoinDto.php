<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

final readonly class CoinDto
{
    /**
     * @param int $purchasePrice minor units of $purchaseCurrency
     * @param int $marketValue minor units of $purchaseCurrency; 0 when the market could not be asked
     * @param string $purchaseDate ISO 8601 with offset
     * @param int $version the stored version: send it back to change or remove exactly this state of the coin
     */
    public function __construct(
        public string $id,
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
        public int $karats,
        public float $pureMetalWeight,
        public int $marketValue,
        public int $version,
    ) {
    }
}

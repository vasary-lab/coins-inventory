<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Query;

use App\Modules\Market\Contracts\Dto\MetalPriceDto;

/**
 * Current market price of a precious metal, per gram of an alloy of the given fineness.
 */
interface MetalPrices
{
    /**
     * @param string $metal "gold", "silver" or "platinum"
     * @param int $karat fineness, 1–24; 24 is the pure metal
     * @param string $currency ISO 4217, three uppercase letters
     * @throws \InvalidArgumentException when the metal, the karat or the currency is not known
     */
    public function pricePerGram(string $metal, int $karat, string $currency): MetalPriceDto;
}

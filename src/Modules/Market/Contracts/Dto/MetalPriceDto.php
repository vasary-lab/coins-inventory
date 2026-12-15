<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Dto;

final readonly class MetalPriceDto
{
    /**
     * @param int $amount minor units per gram; 0 when the market could not be asked
     * @param string|null $provider who gave the price: "xaus"; null when nobody could
     */
    public function __construct(
        public int $amount,
        public string $currency,
        public bool $available,
        public ?string $provider,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Dto;

final readonly class PricePointDto
{
    /**
     * @param string $at ISO 8601 with offset
     * @param float $pricePerGram a gram of the pure metal, major units
     */
    public function __construct(public string $at, public float $pricePerGram)
    {
    }
}

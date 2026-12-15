<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Contracts\Dto;

final readonly class ChartPointDto
{
    /**
     * @param string $day Y-m-d
     * @param float $pricePerGram of the pure metal, major units of the currency
     */
    public function __construct(public string $day, public float $pricePerGram)
    {
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * The closing price of one trading day: a gram of the pure metal, in major units of the asked currency.
 */
final readonly class DailyClose
{
    public function __construct(public \DateTimeImmutable $day, public float $pricePerGram)
    {
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

/**
 * Daily closes and the provider that gave them.
 */
final readonly class PriceSeries
{
    /**
     * @param list<DailyClose> $closes oldest first
     */
    public function __construct(public array $closes, public string $provider)
    {
    }
}

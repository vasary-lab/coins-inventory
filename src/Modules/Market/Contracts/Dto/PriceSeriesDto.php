<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Dto;

final readonly class PriceSeriesDto
{
    /**
     * @param list<PricePointDto> $points oldest first; empty when the history is not available
     * @param bool $available false when the market cannot give the history
     * @param string|null $provider who gave the history: "xaus"; null when nobody could
     */
    public function __construct(public array $points, public bool $available, public ?string $provider)
    {
    }
}

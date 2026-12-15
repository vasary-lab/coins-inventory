<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Dto;

final readonly class QuoteDto
{
    /**
     * @param string $requestedAt ISO 8601 with offset
     * @param string $provider who was asked: "xaus"
     * @param float|null $pricePerGram a gram of the pure metal, major units; null when the request failed
     * @param string|null $failure why there is no price
     */
    public function __construct(
        public string $id,
        public string $requestedAt,
        public string $metal,
        public string $currency,
        public string $provider,
        public ?float $pricePerGram,
        public ?string $failure,
        public int $durationMs,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Domain\Id;

/**
 * One request to the market and what it answered: a price, or why there was none.
 */
final readonly class Quote
{
    /**
     * @param float|null $pricePerGram pure metal, major units as the market publishes it; null when the request failed
     * @param string|null $failure why there is no price
     * @param string $provider the provider that was asked: "xaus"
     * @param int $durationMs how long the provider took to answer
     * @throws \InvalidArgumentException
     */
    private function __construct(
        public Id $id,
        public \DateTimeImmutable $requestedAt,
        public Metal $metal,
        public string $currency,
        public string $provider,
        public ?float $pricePerGram,
        public ?string $failure,
        public int $durationMs,
    ) {
        if (0 > $durationMs) {
            throw new \InvalidArgumentException(\sprintf('A request cannot take %d ms', $durationMs));
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function answered(
        Id $id,
        \DateTimeImmutable $requestedAt,
        SpotPrice $price,
        Metal $metal,
        string $provider,
        int $durationMs,
    ): self {
        return new self(
            id: $id,
            requestedAt: $requestedAt,
            metal: $metal,
            currency: $price->currency,
            provider: $provider,
            pricePerGram: $price->pricePerGram,
            failure: null,
            durationMs: $durationMs,
        );
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function failed(
        Id $id,
        \DateTimeImmutable $requestedAt,
        Metal $metal,
        string $currency,
        string $provider,
        string $failure,
        int $durationMs,
    ): self {
        return new self(
            id: $id,
            requestedAt: $requestedAt,
            metal: $metal,
            currency: $currency,
            provider: $provider,
            pricePerGram: null,
            failure: $failure,
            durationMs: $durationMs,
        );
    }

    /**
     * Rebuilds a stored quote.
     *
     * @throws \InvalidArgumentException
     */
    public static function restore(
        Id $id,
        \DateTimeImmutable $requestedAt,
        Metal $metal,
        string $currency,
        string $provider,
        ?float $pricePerGram,
        ?string $failure,
        int $durationMs,
    ): self {
        if ((null === $pricePerGram) === (null === $failure)) {
            throw new \InvalidArgumentException('A quote has either a price or a failure');
        }

        return new self(
            id: $id,
            requestedAt: $requestedAt,
            metal: $metal,
            currency: $currency,
            provider: $provider,
            pricePerGram: $pricePerGram,
            failure: $failure,
            durationMs: $durationMs,
        );
    }

    public function isAnswered(): bool
    {
        return null !== $this->pricePerGram;
    }
}

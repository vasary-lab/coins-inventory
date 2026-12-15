<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain;

use App\Shared\Domain\Karat;
use App\Shared\Domain\Money;

/**
 * The market quote of one gram of the pure metal, in major units as the market publishes it.
 */
final readonly class SpotPrice
{
    private const int MINOR_UNITS = 100;

    /**
     * @throws \InvalidArgumentException
     */
    public function __construct(public float $pricePerGram, public string $currency)
    {
        if (0.0 > $pricePerGram) {
            throw new \InvalidArgumentException(\sprintf('A spot price cannot be negative, got %F', $pricePerGram));
        }
    }

    /**
     * Price of one gram of an alloy of the given fineness, rounded once, to the minor unit.
     *
     * @throws \InvalidArgumentException when the currency is not ISO 4217
     */
    public function perGramOf(Karat $karat): Money
    {
        return Money::of(
            amount: (int)\round($this->pricePerGram * $karat->value / Karat::PURE * self::MINOR_UNITS),
            currency: $this->currency,
        );
    }
}

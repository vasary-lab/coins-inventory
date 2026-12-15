<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\ValueObject;

use App\Shared\Domain\Money;

/**
 * A weight in grams, never negative. Zero is allowed for a total; a coin itself refuses it.
 */
final readonly class Weight
{
    private function __construct(public float $grams)
    {
    }

    /**
     * @throws \InvalidArgumentException when the weight is negative
     */
    public static function grams(float $grams): self
    {
        if (0.0 > $grams) {
            throw new \InvalidArgumentException(\sprintf('A weight is never negative, got %F g', $grams));
        }

        return new self($grams);
    }

    public static function zero(): self
    {
        return new self(0.0);
    }

    /**
     * The pure metal in this much alloy: 31.1 g at 91.67 % is 28.50937 g.
     */
    public function pure(Purity $purity): self
    {
        return new self($this->grams * $purity->percent / 100);
    }

    public function add(self $other): self
    {
        return new self($this->grams + $other->grams);
    }

    /**
     * What this many grams cost at the given price per gram, rounded once to the minor unit.
     *
     * @throws \InvalidArgumentException
     */
    public function priceAt(Money $perGram): Money
    {
        return Money::of(amount: (int)\round($perGram->amount * $this->grams), currency: $perGram->currency);
    }

    public function isZero(): bool
    {
        return 0.0 === $this->grams;
    }
}

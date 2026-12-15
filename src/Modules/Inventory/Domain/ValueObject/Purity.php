<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Domain\ValueObject;

use App\Shared\Domain\Karat;

/**
 * Share of pure metal in a coin, in percent: 99.99 for a modern bullion coin, 91.67 for a 22-karat one.
 */
final readonly class Purity
{
    private const float WHOLE = 100.0;

    private function __construct(public float $percent)
    {
    }

    /**
     * @throws \InvalidArgumentException when the percentage is not above 0 and at most 100
     */
    public static function percent(float $percent): self
    {
        if (0.0 >= $percent || self::WHOLE < $percent) {
            throw new \InvalidArgumentException(\sprintf('Purity is a percentage above 0 and at most 100, got %F', $percent));
        }

        return new self($percent);
    }

    /**
     * The nearest karat: 91.67 % is 22, 99.99 % is 24.
     *
     * @throws \InvalidArgumentException when the purity is below half a karat (about 2 %)
     */
    public function karat(): Karat
    {
        return Karat::of((int)\round($this->percent / self::WHOLE * Karat::PURE));
    }

    public function equals(self $other): bool
    {
        return $this->percent === $other->percent;
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Fineness of a precious-metal alloy on the 24 scale: 24 is the pure metal, 22 is 22 parts in 24.
 * Contracts carry it as an int; inside a module it is this class.
 */
final readonly class Karat
{
    public const int PURE = 24;

    private function __construct(public int $value)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function of(int $value): self
    {
        if (1 > $value || self::PURE < $value) {
            throw new \InvalidArgumentException(\sprintf('"%d" is not a karat between 1 and %d', $value, self::PURE));
        }

        return new self($value);
    }

    public static function pure(): self
    {
        return new self(self::PURE);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

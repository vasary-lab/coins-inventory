<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Version of an aggregate for optimistic locking: 0 until the aggregate is stored, then one up per save.
 */
final readonly class Version
{
    private function __construct(public int $value)
    {
    }

    public static function initial(): self
    {
        return new self(0);
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function fromInt(int $value): self
    {
        if (0 > $value) {
            throw new \InvalidArgumentException(\sprintf('"%d" is not a valid version', $value));
        }

        return new self($value);
    }

    public function next(): self
    {
        return new self($this->value + 1);
    }

    /**
     * True while the aggregate has never been stored — the repository inserts instead of updating.
     */
    public function isInitial(): bool
    {
        return 0 === $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

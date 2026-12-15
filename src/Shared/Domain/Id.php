<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Identifier of an aggregate: a UUID in lowercase RFC 9562 text form. New ones come from an IdGenerator.
 */
final readonly class Id
{
    /**
     * The variant nibble `[89ab]` also rules out the nil and max UUIDs, which identify no aggregate.
     */
    private const string PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    private function __construct(public string $value)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function fromString(string $value): self
    {
        $normalised = \strtolower($value);

        if (1 !== \preg_match(self::PATTERN, $normalised)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a valid UUID', $value));
        }

        return new self($normalised);
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }
}

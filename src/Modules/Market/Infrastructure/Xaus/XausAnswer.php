<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

/**
 * What xaus.com answered, decoded, and whether the answer really came from xaus.com or from our own HTTP cache.
 */
final readonly class XausAnswer
{
    /**
     * @param array<mixed> $data
     */
    public function __construct(public array $data, public bool $fresh)
    {
    }

    /**
     * A number at a key of the answer; a numeric string is not accepted.
     *
     * @throws XausUnavailable
     */
    public function number(string $key): float
    {
        $value = $this->data[$key] ?? null;

        return \is_int($value) || \is_float($value)
            ? (float)$value
            : throw new XausUnavailable(\sprintf('XAUS answered without a number at "%s"', $key));
    }
}

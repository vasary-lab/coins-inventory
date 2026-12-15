<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Two amounts in different currencies met in one operation. There are no exchange rates here, so
 * the only answer is to refuse.
 */
final class CurrencyMismatch extends \DomainException
{
    public function __construct(public readonly string $expected, public readonly string $given)
    {
        parent::__construct(\sprintf('Expected %s, got %s: one operation, one currency.', $expected, $given));
    }
}

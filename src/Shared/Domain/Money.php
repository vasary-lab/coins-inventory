<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * An amount in minor units and its currency. No floats, and no allocation, rounding or exchange
 * rates — adding any of those means revisiting the decision, not extending this class.
 */
final readonly class Money
{
    private const string CURRENCY_PATTERN = '/^[A-Z]{3}$/';

    private function __construct(public int $amount, public string $currency)
    {
    }

    /**
     * @param int $amount minor units: 1999 is 19.99
     * @param string $currency ISO 4217, three uppercase letters
     * @throws \InvalidArgumentException
     */
    public static function of(int $amount, string $currency): self
    {
        if (0 > $amount) {
            throw new \InvalidArgumentException(\sprintf('"%d" is negative: money never is', $amount));
        }

        if (1 !== \preg_match(self::CURRENCY_PATTERN, $currency)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not an ISO 4217 currency code', $currency));
        }

        return new self(amount: $amount, currency: $currency);
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function zero(string $currency): self
    {
        return self::of(amount: 0, currency: $currency);
    }

    /**
     * @throws CurrencyMismatch
     * @throws \InvalidArgumentException
     */
    public function add(self $other): self
    {
        $this->sameCurrencyAs($other);

        return self::of(amount: $this->amount + $other->amount, currency: $this->currency);
    }

    /**
     * @throws CurrencyMismatch
     * @throws \InvalidArgumentException when the other amount is larger, which would leave less than nothing
     */
    public function subtract(self $other): self
    {
        $this->sameCurrencyAs($other);

        return self::of(amount: $this->amount - $other->amount, currency: $this->currency);
    }

    /**
     * @throws \InvalidArgumentException when the factor is negative
     */
    public function multiply(int $factor): self
    {
        return self::of(amount: $this->amount * $factor, currency: $this->currency);
    }

    public function equals(self $other): bool
    {
        return $this->amount === $other->amount && $this->currency === $other->currency;
    }

    public function isZero(): bool
    {
        return 0 === $this->amount;
    }

    /**
     * @throws CurrencyMismatch
     */
    public function isGreaterThan(self $other): bool
    {
        $this->sameCurrencyAs($other);

        return $this->amount > $other->amount;
    }

    /**
     * @throws CurrencyMismatch
     */
    private function sameCurrencyAs(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new CurrencyMismatch(expected: $this->currency, given: $other->currency);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\CurrencyMismatch;
use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function holdsMinorUnitsAndACurrency(): void
    {
        $price = Money::of(amount: 1999, currency: 'EUR');

        self::assertSame(1999, $price->amount);
        self::assertSame('EUR', $price->currency);
    }

    #[Test]
    public function zeroHasNoAmount(): void
    {
        self::assertTrue(Money::zero('EUR')->isZero());
        self::assertFalse(Money::of(amount: 1, currency: 'EUR')->isZero());
    }

    #[Test]
    public function rejectsANegativeAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::of(amount: -1, currency: 'EUR');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidCurrencies(): iterable
    {
        yield 'empty' => [''];
        yield 'lowercase' => ['eur'];
        yield 'too short' => ['EU'];
        yield 'too long' => ['EURO'];
        yield 'not letters' => ['E1R'];
    }

    #[Test]
    #[DataProvider('invalidCurrencies')]
    public function rejectsACurrencyThatIsNotIso4217(string $currency): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::of(amount: 100, currency: $currency);
    }

    #[Test]
    public function addsAmountsOfTheSameCurrency(): void
    {
        $sum = Money::of(amount: 1999, currency: 'EUR')->add(Money::of(amount: 1, currency: 'EUR'));

        self::assertTrue($sum->equals(Money::of(amount: 2000, currency: 'EUR')));
    }

    #[Test]
    public function subtractsAmountsOfTheSameCurrency(): void
    {
        $difference = Money::of(amount: 500, currency: 'EUR')->subtract(Money::of(amount: 200, currency: 'EUR'));

        self::assertSame(300, $difference->amount);
        self::assertSame('EUR', $difference->currency);
    }

    #[Test]
    public function refusesToSubtractMoreThanThereIs(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::of(amount: 100, currency: 'EUR')->subtract(Money::of(amount: 200, currency: 'EUR'));
    }

    #[Test]
    public function refusesToSubtractDifferentCurrencies(): void
    {
        $this->expectException(CurrencyMismatch::class);

        Money::of(amount: 500, currency: 'EUR')->subtract(Money::of(amount: 200, currency: 'USD'));
    }

    #[Test]
    public function multipliesByAWholeNumber(): void
    {
        self::assertSame(5997, Money::of(amount: 1999, currency: 'EUR')->multiply(3)->amount);
    }

    #[Test]
    public function refusesToMultiplyIntoANegativeAmount(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Money::of(amount: 100, currency: 'EUR')->multiply(-1);
    }

    #[Test]
    public function equalsComparesAmountAndCurrency(): void
    {
        $price = Money::of(amount: 100, currency: 'EUR');

        self::assertTrue($price->equals(Money::of(amount: 100, currency: 'EUR')));
        self::assertFalse($price->equals(Money::of(amount: 101, currency: 'EUR')));
        self::assertFalse($price->equals(Money::of(amount: 100, currency: 'USD')));
    }

    #[Test]
    public function comparesAmountsOfTheSameCurrency(): void
    {
        $more = Money::of(amount: 101, currency: 'EUR');
        $less = Money::of(amount: 100, currency: 'EUR');

        self::assertTrue($more->isGreaterThan($less));
        self::assertFalse($less->isGreaterThan($more));
        self::assertFalse($less->isGreaterThan(Money::of(amount: 100, currency: 'EUR')));
    }

    #[Test]
    public function refusesToAddDifferentCurrencies(): void
    {
        $this->expectException(CurrencyMismatch::class);

        Money::of(amount: 100, currency: 'EUR')->add(Money::of(amount: 100, currency: 'USD'));
    }

    #[Test]
    public function refusesToCompareDifferentCurrencies(): void
    {
        $this->expectException(CurrencyMismatch::class);

        Money::of(amount: 100, currency: 'EUR')->isGreaterThan(Money::of(amount: 100, currency: 'USD'));
    }

    #[Test]
    public function theMismatchNamesBothCurrencies(): void
    {
        try {
            Money::of(amount: 100, currency: 'EUR')->add(Money::of(amount: 100, currency: 'USD'));
        } catch (CurrencyMismatch $mismatch) {
            self::assertSame('EUR', $mismatch->expected);
            self::assertSame('USD', $mismatch->given);

            return;
        }

        self::fail('Adding USD to EUR was allowed.');
    }
}

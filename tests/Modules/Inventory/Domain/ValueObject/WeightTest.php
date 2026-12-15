<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Domain\ValueObject;

use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WeightTest extends TestCase
{
    #[Test]
    public function knowsThePureMetalInAnAlloy(): void
    {
        self::assertSame(28.509370000000004, Weight::grams(31.1)->pure(Purity::percent(91.67))->grams);
    }

    #[Test]
    public function addsUp(): void
    {
        $total = Weight::zero()->add(Weight::grams(31.1))->add(Weight::grams(15.55));

        self::assertEqualsWithDelta(46.65, $total->grams, 0.0000001);
        self::assertTrue(Weight::zero()->isZero());
        self::assertFalse($total->isZero());
    }

    #[Test]
    public function pricesItsGramsRoundedOnceToTheMinorUnit(): void
    {
        $price = Weight::grams(31.09689)->priceAt(Money::of(amount: 2000, currency: 'EUR'));

        self::assertSame(62194, $price->amount);
        self::assertSame('EUR', $price->currency);
    }

    #[Test]
    public function refusesANegativeWeight(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Weight::grams(-0.1);
    }
}

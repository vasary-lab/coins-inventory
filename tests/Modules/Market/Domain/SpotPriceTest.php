<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Domain;

use App\Modules\Market\Domain\SpotPrice;
use App\Shared\Domain\Karat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SpotPriceTest extends TestCase
{
    /**
     * @return iterable<string, array{float, int, int}> price per gram, karat, expected minor units
     */
    public static function karats(): iterable
    {
        yield 'pure gold' => [20.0, 24, 2000];
        yield '22 karat, rounded once' => [20.0, 22, 1833];
        yield 'fraction of a cent rounds half up' => [101.2345, 24, 10123];
    }

    #[Test]
    #[DataProvider('karats')]
    public function pricesAGramOfAnAlloy(float $price, int $karat, int $expected): void
    {
        $money = new SpotPrice(pricePerGram: $price, currency: 'EUR')->perGramOf(Karat::of($karat));

        self::assertSame($expected, $money->amount);
        self::assertSame('EUR', $money->currency);
    }

    #[Test]
    public function refusesANegativePrice(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SpotPrice(pricePerGram: -0.01, currency: 'EUR');
    }
}

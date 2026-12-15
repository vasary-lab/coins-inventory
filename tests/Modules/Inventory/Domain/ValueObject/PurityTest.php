<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Domain\ValueObject;

use App\Modules\Inventory\Domain\ValueObject\Purity;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PurityTest extends TestCase
{
    /**
     * @return iterable<string, array{float, int}>
     */
    public static function karats(): iterable
    {
        yield 'bullion' => [99.99, 24];
        yield 'pure' => [100.0, 24];
        yield 'crown gold' => [91.67, 22];
        yield '18 karat' => [75.0, 18];
        yield 'half a karat rounds up' => [2.1, 1];
    }

    #[Test]
    #[DataProvider('karats')]
    public function knowsItsNearestKarat(float $percent, int $karat): void
    {
        self::assertSame($karat, Purity::percent($percent)->karat()->value);
    }

    /**
     * @return iterable<string, array{float}>
     */
    public static function impossible(): iterable
    {
        yield 'nothing' => [0.0];
        yield 'negative' => [-1.0];
        yield 'purer than pure' => [100.01];
    }

    #[Test]
    #[DataProvider('impossible')]
    public function refusesAnImpossiblePercentage(float $percent): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Purity::percent($percent);
    }

    #[Test]
    public function belowHalfAKaratHasNoKarat(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Purity::percent(2.0)->karat();
    }

    #[Test]
    public function comparesByValue(): void
    {
        self::assertTrue(Purity::percent(99.99)->equals(Purity::percent(99.99)));
        self::assertFalse(Purity::percent(99.99)->equals(Purity::percent(91.67)));
    }
}

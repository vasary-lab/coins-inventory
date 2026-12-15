<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\Karat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class KaratTest extends TestCase
{
    #[Test]
    public function holdsAFinenessOnThe24Scale(): void
    {
        self::assertSame(22, Karat::of(22)->value);
        self::assertSame(24, Karat::pure()->value);
        self::assertTrue(Karat::of(24)->equals(Karat::pure()));
        self::assertFalse(Karat::of(22)->equals(Karat::pure()));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function outsideTheScale(): iterable
    {
        yield 'zero' => [0];
        yield 'negative' => [-1];
        yield 'above pure' => [25];
    }

    #[Test]
    #[DataProvider('outsideTheScale')]
    public function refusesAValueOutsideTheScale(int $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Karat::of($value);
    }
}

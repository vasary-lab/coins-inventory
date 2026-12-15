<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\Version;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class VersionTest extends TestCase
{
    #[Test]
    public function initialVersionIsZero(): void
    {
        self::assertSame(0, Version::initial()->value);
    }

    #[Test]
    public function onlyTheInitialVersionIsInitial(): void
    {
        self::assertTrue(Version::initial()->isInitial());
        self::assertFalse(Version::initial()->next()->isInitial());
    }

    #[Test]
    public function nextIncrementsByOne(): void
    {
        self::assertSame(1, Version::initial()->next()->value);
        self::assertSame(8, Version::fromInt(7)->next()->value);
    }

    #[Test]
    public function nextLeavesTheOriginalUntouched(): void
    {
        $version = Version::fromInt(3);
        $version->next();

        self::assertSame(3, $version->value);
    }

    #[Test]
    public function fromIntAcceptsZeroAndPositiveValues(): void
    {
        self::assertSame(0, Version::fromInt(0)->value);
        self::assertSame(42, Version::fromInt(42)->value);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function invalidVersions(): iterable
    {
        yield 'negative' => [-1];
        yield 'far negative' => [-100];
        yield 'minimum integer' => [\PHP_INT_MIN];
    }

    #[Test]
    #[DataProvider('invalidVersions')]
    public function fromIntRejectsNegativeValues(int $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Version::fromInt($value);
    }

    #[Test]
    public function equalsComparesValues(): void
    {
        self::assertTrue(Version::fromInt(5)->equals(Version::fromInt(5)));
        self::assertFalse(Version::fromInt(5)->equals(Version::fromInt(6)));
    }
}

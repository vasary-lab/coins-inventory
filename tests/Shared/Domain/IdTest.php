<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\Id;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class IdTest extends TestCase
{
    private const string VALUE = '0192f8a4-3c7e-7b4a-9c1d-5e6f7a8b9c0d';
    private const string OTHER_VALUE = '0192f8a4-3c7e-7b4a-9c1d-5e6f7a8b9c0e';

    #[Test]
    public function fromStringNormalisesToLowercaseRfc4122(): void
    {
        $id = Id::fromString(\strtoupper(self::VALUE));

        self::assertSame(self::VALUE, $id->value);
    }

    #[Test]
    public function fromStringAcceptsAnyUuidVersion(): void
    {
        $uuidV1 = 'f81d4fae-7dec-11d0-a765-00a0c91e6bf6';

        self::assertSame($uuidV1, Id::fromString($uuidV1)->value);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'empty' => [''];
        yield 'garbage' => ['not-a-uuid'];
        yield 'too short' => ['0192f8a4-3c7e-7b4a-9c1d'];
        yield 'base58, not RFC 4122' => ['1BKocMc5BnrVcuq2ti4Eqm'];
        yield 'nil, identifies no aggregate' => ['00000000-0000-0000-0000-000000000000'];
        yield 'max, identifies no aggregate' => ['ffffffff-ffff-ffff-ffff-ffffffffffff'];
        yield 'unknown variant' => ['0192f8a4-3c7e-7b4a-0c1d-5e6f7a8b9c0d'];
    }

    #[Test]
    #[DataProvider('invalidIds')]
    public function fromStringRejectsInvalidValues(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Id::fromString($value);
    }

    #[Test]
    public function equalsComparesValues(): void
    {
        self::assertTrue(Id::fromString(self::VALUE)->equals(Id::fromString(\strtoupper(self::VALUE))));
        self::assertFalse(Id::fromString(self::VALUE)->equals(Id::fromString(self::OTHER_VALUE)));
    }

    #[Test]
    public function castsToItsValue(): void
    {
        self::assertSame(self::VALUE, (string)Id::fromString(self::VALUE));
    }
}

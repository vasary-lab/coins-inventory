<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Id;

use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class UuidV7IdGeneratorTest extends TestCase
{
    #[Test]
    public function generatesUuidV7(): void
    {
        $id = new UuidV7IdGenerator()->generate();

        self::assertInstanceOf(UuidV7::class, Uuid::fromString($id->value));
    }

    #[Test]
    public function generatedIdsAreUniqueAndTimeOrdered(): void
    {
        $generator = new UuidV7IdGenerator;

        $first = $generator->generate();
        $second = $generator->generate();

        self::assertFalse($first->equals($second));
        self::assertLessThan($second->value, $first->value);
    }
}

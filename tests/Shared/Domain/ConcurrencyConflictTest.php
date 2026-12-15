<?php

declare(strict_types=1);

namespace App\Tests\Shared\Domain;

use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ConcurrencyConflictTest extends TestCase
{
    #[Test]
    public function carriesTheAggregateItRefusedToOverwrite(): void
    {
        $id = Id::fromString('0192f8a4-3c7e-7b4a-9c1d-5e6f7a8b9c0d');

        $conflict = new ConcurrencyConflict($id);

        self::assertSame($id, $conflict->id);
        self::assertStringContainsString($id->value, $conflict->getMessage());
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Domain\ValueObject;

use App\Modules\Market\Domain\ValueObject\Metal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MetalTest extends TestCase
{
    #[Test]
    public function eachMetalIsQuotedUnderItsIsoCode(): void
    {
        self::assertSame(
            ['gold' => 'XAU', 'silver' => 'XAG', 'platinum' => 'XPT'],
            \array_combine(
                \array_column(Metal::cases(), 'value'),
                \array_map(static fn (Metal $metal): string => $metal->isoCode(), Metal::cases()),
            ),
        );
    }
}

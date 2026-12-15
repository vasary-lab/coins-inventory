<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Domain;

use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Domain\Id;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class QuoteTest extends TestCase
{
    private const string ID = '0193ce8c-5e87-7f73-81de-b17ef561d33c';

    #[Test]
    public function anAnsweredQuoteCarriesThePrice(): void
    {
        $quote = Quote::answered(
            id: Id::fromString(self::ID),
            requestedAt: new \DateTimeImmutable('2026-12-15T10:00:00+00:00'),
            price: new SpotPrice(pricePerGram: 98.76, currency: 'EUR'),
            metal: Metal::Gold,
            provider: 'xaus',
            durationMs: 120,
        );

        self::assertTrue($quote->isAnswered());
        self::assertSame(98.76, $quote->pricePerGram);
        self::assertSame('EUR', $quote->currency);
        self::assertNull($quote->failure);
    }

    #[Test]
    public function aFailedQuoteCarriesTheReason(): void
    {
        $quote = Quote::failed(
            id: Id::fromString(self::ID),
            requestedAt: new \DateTimeImmutable('2026-12-15T10:00:00+00:00'),
            metal: Metal::Gold,
            currency: 'EUR',
            provider: 'xaus',
            failure: 'timeout',
            durationMs: 10000,
        );

        self::assertFalse($quote->isAnswered());
        self::assertSame('timeout', $quote->failure);
    }

    /**
     * @return iterable<string, array{float|null, string|null, int}>
     */
    public static function impossible(): iterable
    {
        yield 'both a price and a failure' => [98.76, 'timeout', 1];
        yield 'neither' => [null, null, 1];
        yield 'negative duration' => [98.76, null, -1];
    }

    #[Test]
    #[DataProvider('impossible')]
    public function refusesAnImpossibleStoredQuote(?float $price, ?string $failure, int $durationMs): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Quote::restore(
            id: Id::fromString(self::ID),
            requestedAt: new \DateTimeImmutable,
            metal: Metal::Gold,
            currency: 'EUR',
            provider: 'xaus',
            pricePerGram: $price,
            failure: $failure,
            durationMs: $durationMs,
        );
    }
}

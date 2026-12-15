<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Infrastructure\Persistence\Redis;

use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Modules\Market\Infrastructure\Persistence\Redis\RedisQuoteHistory;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class RedisQuoteHistoryTest extends RedisWebTestCase
{
    #[Test]
    public function keepsEveryQuoteNewestFirst(): void
    {
        $history = $this->history();
        $history->record(self::answered(at: '2026-12-15T10:00:00.250000+00:00', price: 98.0));
        $history->record(self::failed('2026-12-15T11:00:00+00:00'));
        $history->record(self::answered(at: '2026-12-15T12:00:00+00:00', price: 99.5));

        self::assertSame(3, $history->count());
        $latest = $history->latest(offset: 0, limit: 2);
        $times = \array_map(static fn (Quote $quote): string => $quote->requestedAt->format(\DATE_ATOM), $latest);
        self::assertSame(['2026-12-15T12:00:00+00:00', '2026-12-15T11:00:00+00:00'], $times);
        self::assertSame('timeout', $latest[1]->failure);
        $oldest = $history->latest(offset: 2, limit: 2);
        self::assertSame('2026-12-15T10:00:00.250000+00:00', $oldest[0]->requestedAt->format('Y-m-d\TH:i:s.uP'));
        self::assertSame(98.0, $oldest[0]->pricePerGram);
    }

    #[Test]
    public function aQuoteIsKeptForAMonth(): void
    {
        $history = $this->history();
        $history->record(self::answered(at: '2026-11-01T10:00:00+00:00', price: 90.0));
        $history->record(self::answered(at: '2026-11-16T10:00:00+00:00', price: 95.0));
        self::assertSame(2, $history->count(), 'nothing is older than a month before the newest');

        $history->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 99.0));

        self::assertSame(
            [99.0, 95.0],
            \array_map(static fn (Quote $quote): ?float => $quote->pricePerGram, $history->latest(offset: 0, limit: 10)),
            'the quote of 1 November is older than a month before 15 December; the one of 16 November is not',
        );
    }

    #[Test]
    public function aQuoteExactlyAMonthOldIsStillThere(): void
    {
        $history = $this->history();
        $history->record(self::answered(at: '2026-11-15T10:00:00+00:00', price: 95.0));
        $history->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 99.0));

        self::assertSame(2, $history->count());
    }

    #[Test]
    public function twoEqualQuotesAreBothKept(): void
    {
        $this->history()->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 98.0));
        $this->history()->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 98.0));

        self::assertSame(2, $this->history()->count());
    }

    #[Test]
    public function anUnreadableQuoteIsReported(): void
    {
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->redis()->zadd('market:quotes', ['{"id": "broken"}' => 1]);

        $this->expectException(\UnexpectedValueException::class);

        $this->history()->latest(offset: 0, limit: 10);
    }

    private static function answered(string $at, float $price, string $currency = 'EUR'): Quote
    {
        return Quote::answered(
            id: new UuidV7IdGenerator()->generate(),
            requestedAt: new \DateTimeImmutable($at),
            price: new SpotPrice(pricePerGram: $price, currency: $currency),
            metal: Metal::Gold,
            provider: 'xaus',
            durationMs: 120,
        );
    }

    private static function failed(string $at): Quote
    {
        return Quote::failed(
            id: new UuidV7IdGenerator()->generate(),
            requestedAt: new \DateTimeImmutable($at),
            metal: Metal::Gold,
            currency: 'EUR',
            provider: 'xaus',
            failure: 'timeout',
            durationMs: 10000,
        );
    }

    private function history(): QuoteHistory
    {
        $history = self::getContainer()->get(QuoteHistory::class);
        self::assertInstanceOf(RedisQuoteHistory::class, $history);

        return $history;
    }
}

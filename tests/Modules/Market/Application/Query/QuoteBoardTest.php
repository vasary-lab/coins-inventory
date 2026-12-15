<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application\Query;

use App\Modules\Market\Application\Query\QuoteBoard;
use App\Modules\Market\Contracts\Dto\QuoteDto;
use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use App\Tests\Modules\Market\Fixture\InMemoryQuoteHistory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class QuoteBoardTest extends TestCase
{
    #[Test]
    public function pagesTheHistoryNewestFirst(): void
    {
        $board = new QuoteBoard(self::history(5));

        $first = $board->page(page: 1, perPage: 2);
        $last = $board->page(page: 3, perPage: 2);

        self::assertSame(5, $first->total);
        self::assertSame(3, $first->pages);
        self::assertSame(['2026-12-15T14:00:00+00:00', '2026-12-15T13:00:00+00:00'], self::times($first->quotes));
        self::assertSame(['2026-12-15T10:00:00+00:00'], self::times($last->quotes));
        self::assertSame([], $board->page(page: 4, perPage: 2)->quotes);
    }

    #[Test]
    public function anEmptyHistoryHasOnePage(): void
    {
        $page = new QuoteBoard(new InMemoryQuoteHistory)->page(page: 1, perPage: 25);

        self::assertSame(0, $page->total);
        self::assertSame(1, $page->pages);
        self::assertSame([], $page->quotes);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function outOfRange(): iterable
    {
        yield 'page zero' => [0, 25];
        yield 'empty page' => [1, 0];
        yield 'huge page' => [1, 101];
    }

    #[Test]
    #[DataProvider('outOfRange')]
    public function refusesAPageOutOfRange(int $page, int $perPage): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new QuoteBoard(new InMemoryQuoteHistory)->page(page: $page, perPage: $perPage);
    }

    /**
     * @param list<QuoteDto> $quotes
     * @return list<string>
     */
    private static function times(array $quotes): array
    {
        return \array_map(static fn (QuoteDto $quote): string => $quote->requestedAt, $quotes);
    }

    /**
     * Hourly EUR quotes from 10:00, priced 100.0, 101.0, …
     */
    private static function history(int $count): InMemoryQuoteHistory
    {
        $history = new InMemoryQuoteHistory;

        for ($hour = 0; $hour < $count; ++$hour) {
            $history->record(Quote::answered(
                id: new UuidV7IdGenerator()->generate(),
                requestedAt: new \DateTimeImmutable(\sprintf('2026-12-15T%02d:00:00+00:00', 10 + $hour)),
                price: new SpotPrice(pricePerGram: 100.0 + $hour, currency: 'EUR'),
                metal: Metal::Gold,
                provider: 'xaus',
                durationMs: 100,
            ));
        }

        return $history;
    }
}

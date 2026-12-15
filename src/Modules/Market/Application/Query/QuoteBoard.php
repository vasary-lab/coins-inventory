<?php

declare(strict_types=1);

namespace App\Modules\Market\Application\Query;

use App\Modules\Market\Contracts\Dto\QuoteDto;
use App\Modules\Market\Contracts\Dto\QuotePageDto;
use App\Modules\Market\Contracts\Query\MarketQuotes;
use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;

final readonly class QuoteBoard implements MarketQuotes
{
    private const int MAX_PER_PAGE = 100;

    public function __construct(private QuoteHistory $history)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \UnexpectedValueException
     */
    public function page(int $page, int $perPage): QuotePageDto
    {
        if (1 > $page) {
            throw new \InvalidArgumentException(\sprintf('Pages start at 1, got %d', $page));
        }

        if (1 > $perPage || self::MAX_PER_PAGE < $perPage) {
            throw new \InvalidArgumentException(\sprintf('A page holds 1 to %d quotes, got %d', self::MAX_PER_PAGE, $perPage));
        }

        $total = $this->history->count();

        return new QuotePageDto(
            quotes: \array_map(self::quoteDto(...), $this->history->latest(offset: ($page - 1) * $perPage, limit: $perPage)),
            page: $page,
            perPage: $perPage,
            total: $total,
            pages: \max(1, (int)\ceil($total / $perPage)),
        );
    }

    private static function quoteDto(Quote $quote): QuoteDto
    {
        return new QuoteDto(
            id: (string)$quote->id,
            requestedAt: $quote->requestedAt->format(\DATE_ATOM),
            metal: $quote->metal->value,
            currency: $quote->currency,
            provider: $quote->provider,
            pricePerGram: $quote->pricePerGram,
            failure: $quote->failure,
            durationMs: $quote->durationMs,
        );
    }
}

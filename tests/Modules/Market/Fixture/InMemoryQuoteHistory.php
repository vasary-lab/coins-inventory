<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Fixture;

use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;

final class InMemoryQuoteHistory implements QuoteHistory
{
    /**
     * @var list<Quote> in the order recorded
     */
    public array $quotes = [];

    public bool $broken = false;

    /**
     * @throws \RuntimeException when the test broke it
     */
    public function record(Quote $quote): void
    {
        if ($this->broken) {
            throw new \RuntimeException('The history store is down');
        }

        $this->quotes[] = $quote;
    }

    /**
     * @return list<Quote>
     */
    public function latest(int $offset, int $limit): array
    {
        return \array_slice($this->newestFirst(), $offset, $limit);
    }

    public function count(): int
    {
        return \count($this->quotes);
    }

    /**
     * @return list<Quote>
     */
    private function newestFirst(): array
    {
        $quotes = $this->quotes;
        \usort($quotes, static fn (Quote $left, Quote $right): int => $right->requestedAt <=> $left->requestedAt);

        return $quotes;
    }
}

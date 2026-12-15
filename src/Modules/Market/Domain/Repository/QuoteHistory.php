<?php

declare(strict_types=1);

namespace App\Modules\Market\Domain\Repository;

use App\Modules\Market\Domain\Quote;

/**
 * Every request made to the market, kept without expiry.
 */
interface QuoteHistory
{
    public function record(Quote $quote): void;

    /**
     * @return list<Quote> newest first
     * @throws \UnexpectedValueException when a stored quote cannot be read
     */
    public function latest(int $offset, int $limit): array;

    public function count(): int;
}

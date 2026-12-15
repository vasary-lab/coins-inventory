<?php

declare(strict_types=1);

namespace App\Modules\Market\Contracts\Query;

use App\Modules\Market\Contracts\Dto\QuotePageDto;

/**
 * The record of every request made to the market.
 */
interface MarketQuotes
{
    /**
     * @param int $page from 1; a page past the end is empty
     * @param int $perPage 1–100
     * @throws \InvalidArgumentException when the page or its size is out of range
     * @throws \UnexpectedValueException when a stored quote cannot be read
     */
    public function page(int $page, int $perPage): QuotePageDto;
}

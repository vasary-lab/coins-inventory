<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Command;

/**
 * Add a coin to the collection. With a request id, sending the same command again (a double click, a retry after a
 * timeout) places nothing new and answers with the coin the first one placed. Two coins that are alike — the same
 * issue bought twice — are two commands with two request ids.
 */
final readonly class PlaceCoin
{
    /**
     * @param string|null $requestId what identifies one attempt to place one coin: a token of the form, an idempotency key
     */
    public function __construct(public CoinDetails $coin, public ?string $requestId = null)
    {
    }
}

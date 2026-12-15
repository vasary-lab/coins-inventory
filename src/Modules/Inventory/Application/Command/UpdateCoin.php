<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Command;

/**
 * Replace what is recorded about a coin; it keeps its id. With an expected version, the change is refused when the
 * coin was saved by someone else since that version was read.
 */
final readonly class UpdateCoin
{
    public function __construct(public string $id, public CoinDetails $coin, public ?int $expectedVersion = null)
    {
    }
}

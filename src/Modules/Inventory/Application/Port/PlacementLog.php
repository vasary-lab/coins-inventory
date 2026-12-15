<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Port;

use App\Shared\Domain\Id;

/**
 * Remembers which coin an attempt to place a coin made, for a day, so that the same attempt sent again is recognised.
 */
interface PlacementLog
{
    public function placed(string $requestId): ?Id;

    public function remember(string $requestId, Id $id): void;
}

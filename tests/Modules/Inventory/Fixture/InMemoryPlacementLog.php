<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Application\Port\PlacementLog;
use App\Shared\Domain\Id;

final class InMemoryPlacementLog implements PlacementLog
{
    /**
     * @var array<string, Id>
     */
    public array $remembered = [];

    public function placed(string $requestId): ?Id
    {
        return $this->remembered[$requestId] ?? null;
    }

    public function remember(string $requestId, Id $id): void
    {
        $this->remembered[$requestId] = $id;
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Command;

/**
 * Take a coin out of the collection. With an expected version, only that version of it.
 */
final readonly class RemoveCoin
{
    public function __construct(public string $id, public ?int $expectedVersion = null)
    {
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * The aggregate changed between the load and the save: the repository's UPDATE carried the loaded
 * version in its WHERE and matched no row. Nothing was overwritten; the caller retries or reports.
 */
final class ConcurrencyConflict extends \RuntimeException
{
    public function __construct(public readonly Id $id)
    {
        parent::__construct(\sprintf('Aggregate "%s" was changed by someone else since it was loaded.', $id));
    }
}

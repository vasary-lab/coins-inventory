<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

/**
 * No coin of the collection has this id.
 */
final class CoinNotFound extends \RuntimeException
{
    public function __construct(public readonly string $id)
    {
        parent::__construct(\sprintf('No coin "%s" in the collection.', $id));
    }
}

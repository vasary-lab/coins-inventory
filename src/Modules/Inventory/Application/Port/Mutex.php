<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Port;

/**
 * Runs an action while no other process runs one under the same key.
 */
interface Mutex
{
    /**
     * @template T
     * @param \Closure(): T $action
     * @return T
     * @throws \RuntimeException when the lock cannot be acquired
     */
    public function synchronized(string $key, \Closure $action): mixed;
}

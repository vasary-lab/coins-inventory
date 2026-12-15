<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Application\Port\Mutex;

final class RecordingMutex implements Mutex
{
    /**
     * @var list<string>
     */
    public array $keys = [];

    /**
     * @template T
     * @param \Closure(): T $action
     * @return T
     */
    public function synchronized(string $key, \Closure $action): mixed
    {
        $this->keys[] = $key;

        return $action();
    }
}

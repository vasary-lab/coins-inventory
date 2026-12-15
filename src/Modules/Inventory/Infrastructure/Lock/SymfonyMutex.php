<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Lock;

use App\Modules\Inventory\Application\Port\Mutex;
use Symfony\Component\Lock\Exception\ExceptionInterface;
use Symfony\Component\Lock\LockFactory;

/**
 * Locks in Redis (Symfony Lock), so they hold across every PHP worker and container.
 */
final readonly class SymfonyMutex implements Mutex
{
    public function __construct(private LockFactory $locks)
    {
    }

    /**
     * @template T
     * @param \Closure(): T $action
     * @return T
     * @throws \RuntimeException
     */
    public function synchronized(string $key, \Closure $action): mixed
    {
        $lock = $this->locks->createLock($key);

        try {
            $lock->acquire(true);
        } catch (ExceptionInterface $exception) {
            throw new \RuntimeException(message: \sprintf('Lock "%s" cannot be acquired', $key), previous: $exception);
        }

        try {
            return $action();
        } finally {
            $lock->release();
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Id;

use App\Shared\Domain\Id;
use App\Shared\Domain\IdGenerator;
use Symfony\Component\Uid\Uuid;

/**
 * UUID v7: time-ordered, so ids stay index-friendly as primary keys, and monotonic within a millisecond.
 */
final readonly class UuidV7IdGenerator implements IdGenerator
{
    /**
     * @throws \LogicException
     */
    public function generate(): Id
    {
        $uuid = Uuid::v7()->toRfc4122();

        try {
            return Id::fromString($uuid);
        } catch (\InvalidArgumentException) {
            throw new \LogicException(\sprintf('symfony/uid produced "%s", which is not a valid id', $uuid));
        }
    }
}

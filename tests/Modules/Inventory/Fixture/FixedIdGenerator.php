<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Shared\Domain\Id;
use App\Shared\Domain\IdGenerator;

final readonly class FixedIdGenerator implements IdGenerator
{
    public function __construct(private string $id)
    {
    }

    /**
     * @throws \LogicException
     */
    public function generate(): Id
    {
        try {
            return Id::fromString($this->id);
        } catch (\InvalidArgumentException $exception) {
            throw new \LogicException(message: $exception->getMessage(), previous: $exception);
        }
    }
}

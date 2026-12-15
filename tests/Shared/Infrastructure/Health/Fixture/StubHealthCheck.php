<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Health\Fixture;

use App\Shared\Infrastructure\Health\HealthCheck;
use App\Shared\Infrastructure\Health\HealthCheckFailed;

final class StubHealthCheck implements HealthCheck
{
    public int $runs = 0;

    public function __construct(private readonly string $name, private readonly bool $passes)
    {
    }

    public function name(): string
    {
        return $this->name;
    }

    /**
     * @throws HealthCheckFailed
     */
    public function check(): void
    {
        ++$this->runs;

        if (!$this->passes) {
            throw new HealthCheckFailed(\sprintf('%s is down', $this->name));
        }
    }
}

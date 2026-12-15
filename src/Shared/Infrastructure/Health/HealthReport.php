<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

final readonly class HealthReport
{
    /**
     * @param array<string, bool> $checks check name => passed
     */
    public function __construct(public array $checks)
    {
    }

    public function isHealthy(): bool
    {
        return !\in_array(false, $this->checks, true);
    }
}

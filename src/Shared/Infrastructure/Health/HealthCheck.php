<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * One dependency the application needs to serve requests. Every implementation is picked up automatically:
 * a module adds a check for its own external dependency by implementing this interface in its Infrastructure.
 */
#[AutoconfigureTag(self::TAG)]
interface HealthCheck
{
    public const string TAG = 'app.health_check';

    /**
     * Short key shown in the /health response: "database", "redis"…
     */
    public function name(): string;

    /**
     * Returns when the dependency works; any exception means it does not.
     *
     * @throws \Throwable
     */
    public function check(): void;
}

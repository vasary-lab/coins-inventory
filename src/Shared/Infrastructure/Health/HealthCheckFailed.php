<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

/**
 * The dependency answered, but not the way a healthy one does.
 */
final class HealthCheckFailed extends \RuntimeException
{
}

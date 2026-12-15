<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Runs every check, even after one has failed, so the report names all broken dependencies at once.
 * The reason of a failure goes to the log only: the /health response is public.
 */
final readonly class HealthChecker
{
    /**
     * @param iterable<HealthCheck> $checks
     */
    public function __construct(
        #[AutowireIterator(HealthCheck::TAG)]
        private iterable $checks,
        private LoggerInterface $logger,
    ) {
    }

    public function run(): HealthReport
    {
        $results = [];

        foreach ($this->checks as $check) {
            try {
                $check->check();
                $results[$check->name()] = true;
            } catch (\Throwable $e) {
                $this->logger->error(
                    message: 'Health check "{check}" failed: {reason}',
                    context: ['check' => $check->name(), 'reason' => $e->getMessage(), 'exception' => $e],
                );
                $results[$check->name()] = false;
            }
        }

        return new HealthReport($results);
    }
}

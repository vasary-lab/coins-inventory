<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Health;

use App\Shared\Infrastructure\Health\HealthChecker;
use App\Tests\Shared\Infrastructure\Health\Fixture\StubHealthCheck;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\AbstractLogger;

final class HealthCheckerTest extends TestCase
{
    #[Test]
    public function healthyWhenEveryCheckPasses(): void
    {
        $checker = new HealthChecker(
            checks: [
                new StubHealthCheck(name: 'database', passes: true),
                new StubHealthCheck(name: 'redis', passes: true),
            ],
            logger: $this->logger(),
        );

        $report = $checker->run();

        self::assertTrue($report->isHealthy());
        self::assertSame(['database' => true, 'redis' => true], $report->checks);
    }

    #[Test]
    public function oneFailureMakesTheAppUnhealthyAndTheRemainingChecksStillRun(): void
    {
        $redis = new StubHealthCheck(name: 'redis', passes: false);
        $lock = new StubHealthCheck(name: 'lock', passes: true);
        $logger = $this->logger();

        $report = (new HealthChecker(checks: [$redis, $lock], logger: $logger))->run();

        self::assertFalse($report->isHealthy());
        self::assertSame(['redis' => false, 'lock' => true], $report->checks);
        self::assertSame(1, $lock->runs);
        self::assertSame(['error'], \array_column($logger->records, 'level'));
        self::assertSame(
            ['check' => 'redis', 'reason' => 'redis is down'],
            \array_intersect_key($logger->records[0]['context'], ['check' => true, 'reason' => true]),
        );
    }

    /**
     * @return AbstractLogger&object{records: list<array{level: mixed, context: array<mixed>}>}
     */
    private function logger(): AbstractLogger
    {
        return new class extends AbstractLogger {
            /**
             * @var list<array{level: mixed, context: array<mixed>}>
             */
            public array $records = [];

            /**
             * @param array<mixed> $context
             */
            public function log(mixed $level, string|\Stringable $message, array $context = []): void
            {
                $this->records[] = ['level' => $level, 'context' => $context];
            }
        };
    }
}

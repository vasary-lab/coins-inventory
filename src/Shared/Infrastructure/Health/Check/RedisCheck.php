<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Health\Check;

use App\Shared\Infrastructure\Health\HealthCheck;
use App\Shared\Infrastructure\Health\HealthCheckFailed;
use Predis\ClientInterface;
use Predis\Response\Status;

/**
 * The Redis server: the inventory and the locks live there.
 */
final readonly class RedisCheck implements HealthCheck
{
    public function __construct(private ClientInterface $client)
    {
    }

    public function name(): string
    {
        return 'redis';
    }

    /**
     * @throws HealthCheckFailed
     * @throws \Predis\PredisException when the server cannot be reached
     */
    public function check(): void
    {
        $answer = $this->client->ping();

        if (!$answer instanceof Status || 'PONG' !== $answer->getPayload()) {
            throw new HealthCheckFailed('Redis did not answer PING.');
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Session;

use Predis\ClientInterface;
use Symfony\Component\HttpFoundation\Session\Storage\Handler\RedisSessionHandler as SymfonyRedisSessionHandler;

/**
 * Sessions in Redis under "inventory:session:<id>", through the application's Predis client, so every pod
 * sees the same sessions. They expire with the session's lifetime.
 */
final class RedisSessionHandler extends SymfonyRedisSessionHandler
{
    public function __construct(ClientInterface $client)
    {
        parent::__construct(redis: $client, options: ['prefix' => 'session:']);
    }
}

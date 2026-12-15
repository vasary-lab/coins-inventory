<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence\Redis;

use App\Modules\Inventory\Application\Port\PlacementLog;
use App\Shared\Domain\Id;
use Predis\ClientInterface;

/**
 * "placement:<sha1 of the request id>" holds the id of the coin, for a day.
 */
final readonly class RedisPlacementLog implements PlacementLog
{
    private const string KEY = 'placement:';

    private const int KEPT_SECONDS = 86400;

    public function __construct(private ClientInterface $client)
    {
    }

    public function placed(string $requestId): ?Id
    {
        $id = $this->client->get(self::key($requestId));

        try {
            return \is_string($id)
                ? Id::fromString($id)
                : null;
        } catch (\InvalidArgumentException) {
            return null; // not an id: as if nothing was remembered
        }
    }

    public function remember(string $requestId, Id $id): void
    {
        // phpcs:ignore CoinInventory.Functions.RequireNamedArguments -- Predis commands are __call magic: names would arrive as array keys
        $this->client->set(self::key($requestId), (string)$id, 'EX', self::KEPT_SECONDS);
    }

    private static function key(string $requestId): string
    {
        return self::KEY . \sha1($requestId);
    }
}

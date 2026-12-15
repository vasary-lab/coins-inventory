<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application\Handler;

use App\Modules\Inventory\Application\CoinBuilder;
use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Port\Mutex;
use App\Modules\Inventory\Application\Port\PlacementLog;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Shared\Domain\ConcurrencyConflict;
use App\Shared\Domain\Id;
use App\Shared\Domain\IdGenerator;
use App\Shared\Domain\Version;

final readonly class PlaceCoinHandler
{
    public function __construct(
        private CoinRepository $coins,
        private IdGenerator $ids,
        private CoinBuilder $builder,
        private PlacementLog $log,
        private Mutex $mutex,
    ) {
    }

    /**
     * @return Id of the placed coin; of the one the same attempt placed before, when the command carries a request id
     *     that was seen
     * @throws ConcurrencyConflict when the new id is already taken, which UUID v7 makes practically impossible
     * @throws \InvalidArgumentException when the command does not describe a valid coin
     * @throws \LogicException
     * @throws \RuntimeException when the lock cannot be acquired
     */
    public function __invoke(PlaceCoin $command): Id
    {
        $requestId = $command->requestId;

        if (null === $requestId) {
            return $this->place($command);
        }

        // Two requests with one id at the same moment (a double click) wait for each other: the second finds the first's coin.
        return $this->mutex->synchronized(
            key: 'inventory.place.' . \sha1($requestId),
            action: function () use ($command, $requestId): Id {
                $earlier = $this->log->placed($requestId);

                if (null !== $earlier && null !== $this->coins->get($earlier)) {
                    return $earlier;
                }

                $id = $this->place($command);
                $this->log->remember(requestId: $requestId, id: $id);

                return $id;
            },
        );
    }

    /**
     * @throws ConcurrencyConflict
     * @throws \InvalidArgumentException
     * @throws \LogicException
     */
    private function place(PlaceCoin $command): Id
    {
        $coin = $this->builder->build(id: $this->ids->generate(), details: $command->coin, version: Version::initial());
        $this->coins->save($coin);

        return $coin->id;
    }
}

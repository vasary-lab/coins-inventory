<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Console;

use App\Modules\Inventory\Application\Handler\RestoreInventoryHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'inventory:restore',
    description: 'Replaces the stored inventory with the prepared collection',
)]
final readonly class RestoreInventoryCommand
{
    public function __construct(private RestoreInventoryHandler $restore)
    {
    }

    /**
     * @throws \App\Shared\Domain\ConcurrencyConflict
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     * @throws \UnexpectedValueException
     * @throws \ValueError
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $count = ($this->restore)();
        $io->success(\sprintf('The inventory holds the prepared collection: %d coins.', $count));

        return Command::SUCCESS;
    }
}

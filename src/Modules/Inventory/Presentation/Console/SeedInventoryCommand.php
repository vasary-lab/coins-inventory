<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Console;

use App\Modules\Inventory\Application\Handler\SeedInventoryHandler;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'inventory:seed',
    description: 'Replaces the stored inventory with generated investment coins for a preview',
)]
final readonly class SeedInventoryCommand
{
    public function __construct(private SeedInventoryHandler $seed)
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
        $count = ($this->seed)();
        $io->success(\sprintf('The inventory holds the generated preview collection: %d coins.', $count));

        return Command::SUCCESS;
    }
}

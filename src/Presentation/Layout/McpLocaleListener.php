<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Translation\LocaleAwareInterface;

/**
 * The MCP server over STDIO (`mcp:server`) is a program's interface like the HTTP one: its validation messages are
 * English too.
 */
#[AsEventListener(event: ConsoleEvents::COMMAND)]
final readonly class McpLocaleListener
{
    public function __construct(private LocaleAwareInterface $translator)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function __invoke(ConsoleCommandEvent $event): void
    {
        if ('mcp:server' !== $event->getCommand()?->getName()) {
            return;
        }

        $this->translator->setLocale(Locales::MACHINE);
    }
}

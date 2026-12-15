<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use App\Shared\Presentation\NavigationItem;
use App\Shared\Presentation\NavigationProvider;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Twig\Extension\RuntimeExtensionInterface;

/**
 * The application menu: every module's entries, ordered by position.
 */
final readonly class Navigation implements RuntimeExtensionInterface
{
    /**
     * @param iterable<NavigationProvider> $providers
     */
    public function __construct(
        #[AutowireIterator(NavigationProvider::TAG)]
        private iterable $providers,
    ) {
    }

    /**
     * @return list<NavigationItem>
     */
    public function items(): array
    {
        $items = [];

        foreach ($this->providers as $provider) {
            foreach ($provider->items() as $item) {
                $items[] = $item;
            }
        }

        \usort($items, static fn (NavigationItem $left, NavigationItem $right): int => $left->position <=> $right->position);

        return $items;
    }
}

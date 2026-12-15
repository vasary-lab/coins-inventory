<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Layout;

use App\Presentation\Layout\Navigation;
use App\Shared\Presentation\NavigationItem;
use App\Shared\Presentation\NavigationProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class NavigationTest extends TestCase
{
    #[Test]
    public function collectsTheEntriesOfEveryModuleByPosition(): void
    {
        $navigation = new Navigation([
            self::provider(new NavigationItem(route: 'market_quotes', label: 'nav.quotes', domain: 'market', position: 20)),
            self::provider(new NavigationItem(route: 'inventory_home', label: 'nav.coins', domain: 'inventory', position: 10)),
        ]);

        self::assertSame(
            ['inventory_home', 'market_quotes'],
            \array_map(static fn (NavigationItem $item): string => $item->route, $navigation->items()),
        );
    }

    private static function provider(NavigationItem ...$items): NavigationProvider
    {
        return new readonly class (\array_values($items)) implements NavigationProvider {
            /**
             * @param list<NavigationItem> $items
             */
            public function __construct(private array $items)
            {
            }

            /**
             * @return iterable<NavigationItem>
             */
            public function items(): iterable
            {
                return $this->items;
            }
        };
    }
}

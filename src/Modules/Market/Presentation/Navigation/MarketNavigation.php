<?php

declare(strict_types=1);

namespace App\Modules\Market\Presentation\Navigation;

use App\Shared\Presentation\NavigationItem;
use App\Shared\Presentation\NavigationProvider;

final readonly class MarketNavigation implements NavigationProvider
{
    /**
     * @return iterable<NavigationItem>
     */
    public function items(): iterable
    {
        yield new NavigationItem(route: 'market_quotes', label: 'nav.quotes', domain: 'market', position: 20);
    }
}

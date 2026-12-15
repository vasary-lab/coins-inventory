<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Navigation;

use App\Shared\Presentation\NavigationItem;
use App\Shared\Presentation\NavigationProvider;

final readonly class InventoryNavigation implements NavigationProvider
{
    /**
     * @return iterable<NavigationItem>
     */
    public function items(): iterable
    {
        yield new NavigationItem(route: 'inventory_home', label: 'nav.coins', domain: 'inventory', position: 10);
    }
}

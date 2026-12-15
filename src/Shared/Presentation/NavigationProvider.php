<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * A module's say in the application menu. Every implementation is picked up automatically;
 * a module registers nothing else and knows no layout.
 */
#[AutoconfigureTag(self::TAG)]
interface NavigationProvider
{
    public const string TAG = 'app.navigation_provider';

    /**
     * @return iterable<NavigationItem>
     */
    public function items(): iterable;
}

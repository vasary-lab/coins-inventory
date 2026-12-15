<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

/**
 * One entry of the application menu, handed out by the module that owns the screen behind it.
 * The label is a key in that module's own translation domain.
 */
final readonly class NavigationItem
{
    public function __construct(
        public string $route,
        public string $label,
        public string $domain,
        public int $position,
    ) {
    }
}

<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NavigationExtension extends AbstractExtension
{
    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'navigation', callable: [Navigation::class, 'items'])];
    }
}

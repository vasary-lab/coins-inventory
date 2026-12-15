<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class LocaleExtension extends AbstractExtension
{
    /**
     * @return list<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [new TwigFunction(name: 'supported_locales', callable: static fn (): array => Locales::SUPPORTED)];
    }
}

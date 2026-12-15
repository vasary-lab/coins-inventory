<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

/**
 * The languages of the interface and where the choice of a visitor is kept.
 */
final readonly class Locales
{
    public const array SUPPORTED = ['ru', 'en'];

    public const string COOKIE = 'coins_locale';

    /**
     * The language of the API and the MCP tools.
     */
    public const string MACHINE = 'en';

    /**
     * Whether a path belongs to the API or the MCP endpoint, which answer in English.
     */
    public static function isMachineInterface(string $path): bool
    {
        return 1 === \preg_match('#^/(api|_mcp)(/|$)#', $path);
    }

    public static function isSupported(string $locale): bool
    {
        return \in_array($locale, self::SUPPORTED, true);
    }
}

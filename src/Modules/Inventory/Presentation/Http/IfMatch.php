<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use Symfony\Component\HttpFoundation\Request;

/**
 * The coin's version as HTTP carries it: an ETag of "<version>" on reads, an If-Match on writes.
 */
final readonly class IfMatch
{
    /**
     * The version in If-Match, or null when the header is absent or "*": the write then does not check.
     */
    public static function version(Request $request): ?int
    {
        $header = \trim((string)$request->headers->get('If-Match'));

        if ('' === $header || '*' === $header) {
            return null;
        }

        return 1 === \preg_match('/^(?:W\/)?"?(\d+)"?$/', $header, $match)
            ? (int)$match[1]
            : -1;
    }

    public static function etag(int $version): string
    {
        return \sprintf('"%d"', $version);
    }
}

<?php

declare(strict_types=1);

namespace App\Shared\Presentation;

/**
 * Which page numbers a pager shows: the first, the last and the pages around the current one, with a gap (null) where
 * numbers are left out (a single missing page is shown, not hidden). A history that grows a few pages a day needs this: a link to every page would be a wall.
 */
final readonly class PageWindow
{
    private const int AROUND = 2;

    /**
     * @return list<int|null> page numbers in order, null for "…"
     */
    public static function of(int $page, int $pages): array
    {
        $shown = [];

        for ($number = 1; $number <= $pages; ++$number) {
            if (1 !== $number && $pages !== $number && self::AROUND < \abs($number - $page)) {
                continue;
            }

            $shown[] = $number;
        }

        $window = [];
        $previous = 0;

        foreach ($shown as $number) {
            if (2 === $number - $previous) {
                $window[] = $previous + 1; // a gap of one page is that page: "…" would not be shorter
            } elseif (2 < $number - $previous) {
                $window[] = null;
            }

            $window[] = $number;
            $previous = $number;
        }

        return $window;
    }
}

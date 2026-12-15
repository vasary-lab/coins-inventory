<?php

declare(strict_types=1);

namespace App\Tests\Shared\Presentation;

use App\Shared\Presentation\PageWindow;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PageWindowTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, list<int|null>}>
     */
    public static function windows(): iterable
    {
        yield 'a single page' => [1, 1, [1]];
        yield 'few pages are all shown' => [3, 5, [1, 2, 3, 4, 5]];
        yield 'near the start' => [1, 20, [1, 2, 3, null, 20]];
        yield 'in the middle' => [10, 20, [1, null, 8, 9, 10, 11, 12, null, 20]];
        yield 'near the end' => [20, 20, [1, null, 18, 19, 20]];
        yield 'one page left out is not worth a gap' => [5, 20, [1, 2, 3, 4, 5, 6, 7, null, 20]];
        yield 'a long way from a gap of one' => [4, 9, [1, 2, 3, 4, 5, 6, null, 9]];
    }

    /**
     * @param list<int|null> $expected
     */
    #[Test]
    #[DataProvider('windows')]
    public function showsTheEndsAndTheNeighboursOfTheCurrentPage(int $page, int $pages, array $expected): void
    {
        self::assertSame($expected, PageWindow::of(page: $page, pages: $pages));
    }
}

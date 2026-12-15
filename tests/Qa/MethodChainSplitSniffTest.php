<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class MethodChainSplitSniffTest extends SniffTestCase
{
    /**
     * @return iterable<string, array{string, list<int>}> code => lines with an error
     */
    public static function chains(): iterable
    {
        yield 'one line' => ['$this->one()->two();', []];
        yield 'fully split' => ["\$this\n    ->one()\n    ->two();", []];
        yield 'single call split' => ["\$this\n    ->one();", []];
        yield 'first link not split' => ["\$this->one()\n    ->two();", [1]];
        yield 'last link not split' => ["\$this\n    ->one()->two();", [2]];
        yield 'property then calls' => ["\$this->repo->find()\n    ->one();", [1, 1]];
        yield 'array access in chain' => ["\$this->items()[0]\n    ->name();", [1]];
        yield 'nullsafe' => ["\$a?->b()\n    ?->c();", [1]];
        yield 'nested chain is separate' => ["\$this\n    ->call(\$x->a()->b())\n    ->done();", []];
        yield 'two chains in one statement' => ['$a = $b->c()->d() + $e->f()->g();', []];
    }

    /**
     * @param list<int> $expectedLines
     */
    #[Test]
    #[DataProvider('chains')]
    public function reportsTheExpectedLines(string $code, array $expectedLines): void
    {
        self::assertSame($expectedLines, $this->errorLines(sniff: 'CoinInventory.Formatting.MethodChainSplit', code: $code));
    }
}

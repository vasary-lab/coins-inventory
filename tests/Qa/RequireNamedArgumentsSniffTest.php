<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class RequireNamedArgumentsSniffTest extends SniffTestCase
{
    /**
     * @return iterable<string, array{string, list<int>}> code => lines with an error
     */
    public static function calls(): iterable
    {
        yield 'method, named' => ['$this->find(id: $id, lock: true);', []];
        yield 'method, positional' => ['$this->find($id, true);', [1]];
        yield 'method, partly named' => ['$this->find($id, lock: true);', [1]];
        yield 'single argument' => ['$this->get($id);', []];
        yield 'no arguments' => ['$this->all();', []];
        yield 'static call' => ['Money::of(100, "EUR");', [1]];
        yield 'new' => ['new Money(100, "EUR");', [1]];
        yield 'new self' => ['new self(100, "EUR");', [1]];
        yield 'user function' => ['format_money(100, "EUR");', [1]];
        yield 'built-in function' => ['in_array($x, $list, true);', []];
        yield 'fully qualified built-in' => ['\\sprintf("%s-%s", $a, $b);', []];
        yield 'method named like a built-in' => ['$this->sprintf($a, $b);', [1]];
        yield 'attribute' => ["#[Route('/x', 'x')]\nfunction a(): void {}", [1]];
        yield 'attribute, named' => ["#[Route(path: '/x', name: 'x')]\nfunction a(): void {}", []];
        yield 'unpacking' => ['$this->handle(...$arguments);', []];
        yield 'first-class callable' => ['$f = $this->handle(...);', []];
        yield 'PHPUnit assertion' => ['self::assertSame($a, $b);', []];
        yield 'Symfony assertion, positional' => ['self::assertResponseHeaderSame("Cache-Control", "no-store");', [1]];
        yield 'Symfony assertion, named' => [
            'self::assertResponseHeaderSame(headerName: "Cache-Control", expectedValue: "no-store");',
            [],
        ];

        yield 'Symfony assertion, single argument' => ['self::assertResponseStatusCodeSame(503);', []];
        yield 'Pest test' => ['test("does a thing", function () {});', []];
        yield 'Pest it' => ['it("does a thing", function () {});', []];
        yield 'dynamic call' => ['$callback($a, $b);', []];
        yield 'nested call counted separately' => ['$this->find(id: $this->resolve($a, $b), lock: true);', [1]];
        yield 'commas in nested array and closure' => [
            '$this->run(items: [$a, $b], then: static function ($x, $y) { return [$x, $y]; });',
            [],
        ];

        yield 'trailing comma' => ["\$this->find(\n    id: \$id,\n    lock: true,\n);", []];
        yield 'declarations are not calls' => ['function a(int $a, int $b): void {} $f = fn ($a, $b) => 1;', []];
        yield 'control structures are not calls' => ['if ($a) {} foreach ($a as $b) {} isset($a, $b);', []];
    }

    /**
     * @param list<int> $expectedLines
     */
    #[Test]
    #[DataProvider('calls')]
    public function reportsTheExpectedLines(string $code, array $expectedLines): void
    {
        self::assertSame($expectedLines, $this->errorLines(sniff: 'CoinInventory.Functions.RequireNamedArguments', code: $code));
    }
}

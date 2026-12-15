<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class MultiLineDocCommentSniffTest extends SniffTestCase
{
    private const string SNIFF = 'CoinInventory.Commenting.MultiLineDocComment';

    private const string METHOD = "final class Thing\n{\n    /** @throws \\LogicException */\n"
        . "    public function go(): void\n    {\n    }\n}";

    /**
     * @return iterable<string, array{string, list<int>}> code => lines with an error
     */
    public static function docComments(): iterable
    {
        yield 'class' => ["/** A thing. */\nfinal class Thing\n{\n}", [1]];
        yield 'interface' => ["/** A thing. */\ninterface Thing\n{\n}", [1]];
        yield 'function' => ["/** @return list<int> */\nfunction all(): array\n{\n    return [];\n}", [1]];
        yield 'method' => [self::METHOD, [3]];
        yield 'constant' => ["final class Thing\n{\n    /** The cap. */\n    public const int MAX = 1;\n}", [3]];
        yield 'attribute between' => ["/** A marker. */\n#[\\Attribute]\nfinal class Marker\n{\n}", [1]];
        yield 'already multi-line' => ["/**\n * A thing.\n */\nfinal class Thing\n{\n}", []];
        yield 'property is another sniff' => ["final class Thing\n{\n    /** @var list<string> */\n"
            . "    public array \$items = [];\n}", []];

        yield 'inline before a return' => ["function f(): array\n{\n    /** @var list<string> */\n"
            . "    return g();\n}", []];

        yield 'inline before an assignment' => ["/** @var array{a: int} \$row */\n\$row = f();", []];
    }

    /**
     * @param list<int> $expectedLines
     */
    #[Test]
    #[DataProvider('docComments')]
    public function reportsTheExpectedLines(string $code, array $expectedLines): void
    {
        self::assertSame($expectedLines, $this->errorLines(sniff: self::SNIFF, code: $code));
    }

    #[Test]
    public function theFixerKeepsTheIndentationAndTheContent(): void
    {
        $expected = "final class Thing\n{\n    /**\n     * @throws \\LogicException\n     */\n"
            . "    public function go(): void\n    {\n    }\n}";

        self::assertSame($expected, $this->fixed(sniff: self::SNIFF, code: self::METHOD));
    }
}

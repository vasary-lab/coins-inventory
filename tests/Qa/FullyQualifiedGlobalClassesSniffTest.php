<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class FullyQualifiedGlobalClassesSniffTest extends SniffTestCase
{
    private const string SNIFF = 'CoinInventory.Namespaces.FullyQualifiedGlobalClasses';

    /**
     * @return iterable<string, array{string, list<int>}> code => lines with an error
     */
    public static function imports(): iterable
    {
        yield 'global class' => ["namespace App;\nuse DateTimeImmutable;\n", [2]];
        yield 'global class with leading backslash' => ["namespace App;\nuse \\DateTimeImmutable;\n", [2]];
        yield 'global class with alias' => ["namespace App;\nuse DateTimeImmutable as Moment;\n", [2]];
        yield 'namespaced class' => ["namespace App;\nuse Symfony\\Component\\Uid\\Uuid;\n", []];
        yield 'global function' => ["namespace App;\nuse function sprintf;\n", []];
        yield 'global constant' => ["namespace App;\nuse const PHP_EOL;\n", []];
        yield 'trait' => ["namespace App;\nfinal class A\n{\n    use SomeTrait;\n}\n", []];
        yield 'closure use' => ["namespace App;\n\$f = function () use (\$a) {};\n", []];
    }

    /**
     * @param list<int> $expectedLines
     */
    #[Test]
    #[DataProvider('imports')]
    public function reportsTheExpectedLines(string $code, array $expectedLines): void
    {
        self::assertSame($expectedLines, $this->errorLines(sniff: self::SNIFF, code: $code));
    }

    #[Test]
    public function fixesTheImportAndEveryReference(): void
    {
        $code = <<<'PHP'
            namespace App;

            use DateTimeImmutable;
            use Symfony\Component\Uid\Uuid;

            final class A
            {
                /** @param DateTimeImmutable|null $at */
                public function a(?DateTimeImmutable $at): DateTimeImmutable
                {
                    $this->DateTimeImmutable = Uuid::v7();

                    return $at ?? new DateTimeImmutable() ?? DateTimeImmutable::createFromFormat('U', '0');
                }
            }

            PHP;

        $expected = <<<'PHP'
            namespace App;

            use Symfony\Component\Uid\Uuid;

            final class A
            {
                /** @param \DateTimeImmutable|null $at */
                public function a(?\DateTimeImmutable $at): \DateTimeImmutable
                {
                    $this->DateTimeImmutable = Uuid::v7();

                    return $at ?? new \DateTimeImmutable() ?? \DateTimeImmutable::createFromFormat('U', '0');
                }
            }

            PHP;

        self::assertSame($expected, $this->fixed(sniff: self::SNIFF, code: $code));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Qa;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class TestAttributesSniffTest extends SniffTestCase
{
    /**
     * @return iterable<string, array{string, list<string>}> class body => "line Code" of each error
     */
    public static function classBodies(): iterable
    {
        yield 'attribute' => ["#[Test]\npublic function works(): void {}", []];
        yield 'fully qualified attribute' => [
            "#[\\PHPUnit\\Framework\\Attributes\\Test]\npublic function works(): void {}",
            [],
        ];

        yield 'attribute with data provider' => [
            "#[Test]\n#[DataProvider('cases')]\npublic function works(int \$a): void {}",
            [],
        ];

        yield 'missing attribute' => ['public function works(): void {}', ['4 MissingTestAttribute']];
        yield 'test prefix' => ["#[Test]\npublic function testWorks(): void {}", ['5 TestPrefix']];
        yield 'test prefix without attribute' => [
            'public function testWorks(): void {}',
            ['4 TestPrefix', '4 MissingTestAttribute'],
        ];

        yield 'data provider is public static' => ['public static function cases(): iterable { yield []; }', []];
        yield 'data provider with test prefix' => [
            'public static function testCases(): iterable { yield []; }',
            ['4 TestPrefix'],
        ];

        yield 'lifecycle methods' => [
            'protected function setUp(): void {} public static function setUpBeforeClass(): void {}',
            [],
        ];

        yield 'private helper' => ['private function helper(): void {}', []];
        yield '@dataProvider annotation' => [
            "/** @dataProvider cases */\n#[Test]\npublic function works(): void {}",
            ['4 Annotation'],
        ];

        yield '@test annotation' => [
            "/**\n * @test\n */\npublic function works(): void {}",
            ['5 Annotation', '7 MissingTestAttribute'],
        ];

        yield 'closure inside a test' => ["#[Test]\npublic function works(): void { \$f = function () {}; }", []];
    }

    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('classBodies')]
    public function reportsTheExpectedErrors(string $body, array $expected): void
    {
        $code = "namespace App\\Tests;\nfinal class ThingTest extends TestCase\n{\n" . $body . "\n}\n";

        self::assertSame($expected, $this->errors($code));
    }

    #[Test]
    public function ignoresClassesThatAreNotTests(): void
    {
        $notTests = "namespace App;\nfinal class Thing extends Base\n{\n    public function testWorks(): void {}\n}\n"
            . "final class OtherTest\n{\n    public function works(): void {}\n}\n";

        self::assertSame([], $this->errors($notTests));
    }

    /**
     * "CoinInventory.Testing.TestAttributes.TestPrefix" => "TestPrefix"
     */
    private static function errorCode(string $source): string
    {
        $parts = \explode('.', $source);

        return \end($parts);
    }

    /**
     * @return list<string>
     */
    private function errors(string $code): array
    {
        return \array_map(
            static fn (array $message): string => $message['line'] . ' ' . self::errorCode($message['source']),
            $this->messages(sniff: 'CoinInventory.Testing.TestAttributes', code: $code),
        );
    }
}

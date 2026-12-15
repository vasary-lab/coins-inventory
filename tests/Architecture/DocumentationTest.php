<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AGENTS.md is loaded by every agent session, so it stays short and points at what exists; the module articles keep
 * pace with the modules; a link in the documentation leads somewhere.
 */
final class DocumentationTest extends TestCase
{
    private const int AGENTS_MAX_LINES = 220;

    private const string ROOT = __DIR__ . '/../..';

    private const string PATH = '/`((?:src|docs|config|qa|tests|assets|bin|public|scripts|\.docker|\.github)\/[^`\s]*)`/';

    private const string CLASS_NAME = '/`(?:App\\\\)?((?:Shared|Modules|Presentation)(?:\\\\[A-Z][A-Za-z0-9]*)+)(?:::[A-Za-z]+\(\))?`/';

    private const string LINK = '/\]\(([^)\s]+)\)/';

    #[Test]
    public function agentsStaysShort(): void
    {
        $lines = \count(\file(self::ROOT . '/AGENTS.md') ?: []);

        self::assertLessThanOrEqual(
            self::AGENTS_MAX_LINES,
            $lines,
            'AGENTS.md holds rules and pointers; how a module works belongs in docs/modules/',
        );
    }

    #[Test]
    public function everyPathAgentsNamesExists(): void
    {
        \preg_match_all(self::PATH, self::read('AGENTS.md'), $matches);
        $missing = [];

        foreach ($matches[1] as $path) {
            if (\preg_match('/[<*{…]/', $path)) {
                continue;
            }

            $clean = \rtrim(\explode('#', $path)[0], '/.,:;');

            if (\file_exists(self::ROOT . '/' . $clean) || \file_exists(self::ROOT . '/' . $clean . '.php')) {
                continue;
            }

            $missing[] = $path;
        }

        self::assertSame([], $missing, 'AGENTS.md names a path that does not exist');
    }

    #[Test]
    public function everyClassAgentsNamesExists(): void
    {
        \preg_match_all(self::CLASS_NAME, self::read('AGENTS.md'), $matches);
        $missing = [];

        foreach (\array_unique($matches[1]) as $name) {
            $fqcn = 'App\\' . $name;
            $directory = self::ROOT . '/src/' . \str_replace('\\', '/', $name);

            if (
                \class_exists($fqcn)
                || \interface_exists($fqcn)
                || \enum_exists($fqcn)
                || \trait_exists($fqcn)
                || \is_dir($directory)
            ) {
                continue;
            }

            $missing[] = $name;
        }

        self::assertSame([], $missing, 'AGENTS.md names a class or namespace that does not exist');
    }

    #[Test]
    public function everyModuleHasItsArticle(): void
    {
        $missing = [];

        foreach (\glob(self::ROOT . '/src/Modules/*', \GLOB_ONLYDIR) ?: [] as $module) {
            $article = self::ROOT . '/docs/modules/' . \strtolower(\basename($module)) . '.md';

            if (\is_file($article)) {
                continue;
            }

            $missing[] = \basename($module);
        }

        self::assertSame([], $missing, 'a module without an article in docs/modules/');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function documents(): iterable
    {
        yield 'AGENTS.md' => ['AGENTS.md'];

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/docs'));

        foreach ($files as $file) {
            if (!$file instanceof \SplFileInfo || 'md' !== $file->getExtension()) {
                continue;
            }

            $relative = \substr($file->getPathname(), \strlen(self::ROOT) + 1);

            yield $relative => [$relative];
        }
    }

    #[Test]
    #[DataProvider('documents')]
    public function everyLinkLeadsToAFile(string $document): void
    {
        \preg_match_all(self::LINK, self::read($document), $matches);
        $base = \dirname(self::ROOT . '/' . $document);
        $broken = [];

        foreach ($matches[1] as $target) {
            if (\preg_match('#^(https?:|mailto:|\#)#', $target)) {
                continue;
            }

            $path = \explode('#', $target)[0];

            if (\file_exists($base . '/' . $path)) {
                continue;
            }

            $broken[] = $target;
        }

        self::assertSame([], $broken, $document . ' links to what does not exist');
    }

    private static function read(string $relative): string
    {
        return (string)\file_get_contents(self::ROOT . '/' . $relative);
    }
}

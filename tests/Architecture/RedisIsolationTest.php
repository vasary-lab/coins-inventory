<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPUnit\Framework\Attributes\Test;
use Predis\ClientInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Tests share the development Redis server and keep to logical database 1; development data lives in database 0.
 * The isolation holds only while the test client really selects database 1 and while no test empties every
 * database at once. This test guards both.
 */
final class RedisIsolationTest extends KernelTestCase
{
    private const string ROOT = __DIR__ . '/../..';

    private const string FLUSH_EVERY_DATABASE = '/flush' . 'all/i';

    #[Test]
    public function theTestClientWorksInDatabaseOne(): void
    {
        self::bootKernel();
        $client = self::getContainer()->get(ClientInterface::class);
        self::assertInstanceOf(ClientInterface::class, $client);

        $info = $client->executeRaw(['CLIENT', 'INFO']);

        self::assertIsString($info);
        self::assertMatchesRegularExpression('/(^|\s)db=1(\s|$)/', $info, 'the test Redis client is not in database 1');
    }

    #[Test]
    public function noCodeEmptiesEveryDatabase(): void
    {
        $offenders = [];

        foreach (['src', 'tests'] as $directory) {
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT . '/' . $directory));

            foreach ($files as $file) {
                if (!$file instanceof \SplFileInfo || 'php' !== $file->getExtension()) {
                    continue;
                }

                if (1 !== \preg_match(self::FLUSH_EVERY_DATABASE, (string)\file_get_contents($file->getPathname()))) {
                    continue;
                }

                $offenders[] = \substr($file->getPathname(), \strlen(self::ROOT) + 1);
            }
        }

        self::assertSame([], $offenders, 'emptying every database wipes development data too; use FLUSHDB');
    }
}

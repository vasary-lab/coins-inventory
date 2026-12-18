<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Console;

use App\Modules\Inventory\Application\PreviewCollection;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedInventoryCommandTest extends RedisWebTestCase
{
    #[Test]
    public function replacesTheInventoryWithThePreviewCollection(): void
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);
        $repository->save(CoinFixture::eagle());
        $expected = \iterator_count(new PreviewCollection()->coins());

        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('inventory:seed'));
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString(\sprintf('%d coins', $expected), $tester->getDisplay());
        self::assertCount($expected, $repository->all());
        self::assertNull($repository->get(CoinFixture::eagle()->id));
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Console;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class RestoreInventoryCommandTest extends RedisWebTestCase
{
    #[Test]
    public function replacesTheInventoryWithThePreparedCollection(): void
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);
        $repository->save(CoinFixture::eagle());

        $tester = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('inventory:restore'));
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('16 coins', $tester->getDisplay());
        self::assertCount(16, $repository->all());
        self::assertNull($repository->get(CoinFixture::eagle()->id));
    }
}

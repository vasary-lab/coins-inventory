<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Modules\Inventory\Infrastructure\Persistence\Redis\RedisCoinRepository;
use App\Modules\Market\Application\Query\SpotPriceBoard;
use App\Modules\Market\Contracts\Query\MetalPrices;
use App\Shared\Domain\IdGenerator;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * The kernel boots in the test environment and each module's ports resolve to their implementations.
 * The kernel itself is excluded from coverage; this test is what proves it works.
 */
final class KernelBootTest extends KernelTestCase
{
    #[Test]
    public function kernelBootsAndThePortsResolve(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        self::assertInstanceOf(RedisCoinRepository::class, $container->get(CoinRepository::class));
        self::assertInstanceOf(SpotPriceBoard::class, $container->get(MetalPrices::class));
        self::assertInstanceOf(UuidV7IdGenerator::class, $container->get(IdGenerator::class));
    }
}

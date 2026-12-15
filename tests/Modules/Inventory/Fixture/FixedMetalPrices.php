<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Application\Port\MetalPrices;
use App\Modules\Inventory\Application\SourcedPrice;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Shared\Domain\Money;

/**
 * Every metal at a fixed price per gram of the pure metal, given by the source "test"; null means the market is down.
 */
final readonly class FixedMetalPrices implements MetalPrices
{
    /**
     * @param int|null $pureMetalPerGram minor units
     */
    public function __construct(private ?int $pureMetalPerGram)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function pureMetalPerGram(Metal $metal, string $currency): ?SourcedPrice
    {
        return null === $this->pureMetalPerGram
            ? null
            : new SourcedPrice(price: Money::of(amount: $this->pureMetalPerGram, currency: $currency), source: 'test');
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Acl;

use App\Modules\Inventory\Application\Port\MetalPrices;
use App\Modules\Inventory\Application\SourcedPrice;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Market\Contracts\Query\MetalPrices as MarketMetalPricesQuery;
use App\Shared\Domain\Karat;
use App\Shared\Domain\Money;

/**
 * The inventory's metal prices, read from the Market module. The only class of Inventory that names Market.
 */
final readonly class MarketMetalPrices implements MetalPrices
{
    public function __construct(private MarketMetalPricesQuery $market)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function pureMetalPerGram(Metal $metal, string $currency): ?SourcedPrice
    {
        $price = $this->market->pricePerGram(metal: $metal->value, karat: Karat::PURE, currency: $currency);

        return $price->available && null !== $price->provider
            ? new SourcedPrice(price: Money::of(amount: $price->amount, currency: $price->currency), source: $price->provider)
            : null;
    }
}

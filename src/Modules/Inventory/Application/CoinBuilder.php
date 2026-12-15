<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;

/**
 * Turns the entered details into a coin, for placing and for updating alike.
 */
final readonly class CoinBuilder
{
    /**
     * @throws \InvalidArgumentException when the details do not describe a valid coin
     */
    public function build(Id $id, CoinDetails $details, Version $version): Coin
    {
        try {
            $purchaseDate = new \DateTimeImmutable($details->purchaseDate);
        } catch (\Throwable $exception) {
            throw new \InvalidArgumentException(
                message: \sprintf('"%s" is not a date', $details->purchaseDate),
                previous: $exception,
            );
        }

        return new Coin(
            id: $id,
            name: $details->name,
            description: $details->description,
            purchasePrice: Money::of(amount: $details->purchasePrice, currency: $details->purchaseCurrency),
            metal: Metal::tryFrom(\strtolower($details->metal))
                ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known metal', $details->metal)),
            weight: Weight::grams($details->weight),
            purity: Purity::percent($details->purity),
            nominal: $details->nominal,
            country: Country::tryFrom($details->country)
                ?? throw new \InvalidArgumentException(\sprintf('"%s" is not a known country', $details->country)),
            year: $details->year,
            purchaseDate: $purchaseDate,
            version: $version,
        );
    }
}

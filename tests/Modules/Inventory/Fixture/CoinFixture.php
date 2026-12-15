<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Fixture;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;

/**
 * Three coins whose values at 20.00 per gram are known: see the profitability tests.
 */
final readonly class CoinFixture
{
    public const string EAGLE = '01a4bd7c-9f34-4e22-94af-1134ae561f77';

    public const string MAPLE_LEAF = '02b7de8f-8e45-5c11-82bc-b38ecf671a55';

    public const string BRITANNIA = '0193ce8c-5e87-7f73-81de-b17ef561d33c';

    /**
     * @return list<Coin>
     * @throws \InvalidArgumentException
     */
    public static function all(): array
    {
        return [self::eagle(), self::mapleLeaf(), self::britannia()];
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function eagle(?Version $version = null): Coin
    {
        return new Coin(
            id: Id::fromString(self::EAGLE),
            name: 'Golden Eagle',
            description: 'A stunning silver coin from the USA',
            purchasePrice: Money::of(amount: 250000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: Weight::grams(33.93),
            purity: Purity::percent(91.67),
            nominal: 1,
            country: Country::USA,
            year: 2023,
            purchaseDate: new \DateTimeImmutable('2023-11-15T14:30:00+02:00'),
            version: $version ?? Version::initial(),
        );
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function mapleLeaf(?Version $version = null): Coin
    {
        return new Coin(
            id: Id::fromString(self::MAPLE_LEAF),
            name: 'Maple Leaf',
            description: 'Iconic Canadian gold coin',
            purchasePrice: Money::of(amount: 190000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: Weight::grams(31.1),
            purity: Purity::percent(99.99),
            nominal: 50,
            country: Country::Australia,
            year: 2022,
            purchaseDate: new \DateTimeImmutable('2023-10-20T09:45:00+02:00'),
            version: $version ?? Version::initial(),
        );
    }

    /**
     * @throws \InvalidArgumentException
     */
    public static function britannia(?Version $version = null): Coin
    {
        return new Coin(
            id: Id::fromString(self::BRITANNIA),
            name: 'Britannia 1/2 oz Gold',
            description: 'Gold investment coin',
            purchasePrice: Money::of(amount: 155000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: Weight::grams(15.55),
            purity: Purity::percent(99.99),
            nominal: 50,
            country: Country::UnitedKingdom,
            year: 2024,
            purchaseDate: new \DateTimeImmutable('2023-12-01T00:15:00+02:00'),
            version: $version ?? Version::initial(),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Application;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;

/**
 * The collection as it was recorded by hand: inventory:restore replaces the stored inventory with it. Weight is the
 * weight of the whole coin and purity the share of gold in it: 1 oz American Eagle and Krugerrand are 33.93 g of 22-karat
 * gold (91.67 %), which holds the 31.1035 g of pure gold; Maple Leaf, Buffalo, Kangaroo and Britannia 2024 on are 24-karat.
 */
final readonly class PreparedCollection
{
    /**
     * @return \Generator<int, Coin>
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     */
    public function coins(): \Generator
    {
        yield self::coin(
            id: 'd606e4f1-a3e4-4b17-a984-370f2b05a1ab',
            name: 'Britannia 2025',
            description: 'Investment gold coin from United Kingdom',
            purchasePrice: Money::of(amount: 276500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::UnitedKingdom,
            year: 2025,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: 'b4c8ebe7-52c3-42e7-b9b3-986023cb47e0',
            name: 'Britannia 2024',
            description: 'Investment gold coin from United Kingdom',
            purchasePrice: Money::of(amount: 271300, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::UnitedKingdom,
            year: 2024,
            purchaseDate: '2025-01-09T12:05:32+02:00',
        );

        yield self::coin(
            id: '705bc868-97c9-463f-ac2f-5af53edc8edc',
            name: 'Britannia 2025',
            description: 'Investment gold coin from United Kingdom',
            purchasePrice: Money::of(amount: 276500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::UnitedKingdom,
            year: 2025,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: '62e15c13-f8c4-4cea-a22a-f02fadaca84f',
            name: 'Buffalo 2013',
            description: 'Investment gold coin from USA',
            purchasePrice: Money::of(amount: 290000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: Country::USA,
            year: 2013,
            purchaseDate: '2025-02-13T12:15:00+02:00',
        );

        yield self::coin(
            id: '64d00a52-2f38-4fc1-b6d6-ffd1ff414488',
            name: 'Buffalo 2025',
            description: 'Investment gold coin from USA',
            purchasePrice: Money::of(amount: 284200, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: Country::USA,
            year: 2025,
            purchaseDate: '2025-01-30T13:47:49+02:00',
        );

        yield self::coin(
            id: '9b4e1170-b626-4854-a003-1fb5d6f51309',
            name: 'American Eagle 2023',
            description: 'Investment gold coin from USA',
            purchasePrice: Money::of(amount: 290000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 33.93,
            purity: 91.67,
            nominal: 50,
            country: Country::USA,
            year: 2023,
            purchaseDate: '2025-01-30T16:32:57+02:00',
        );

        yield self::coin(
            id: '6681c26e-1141-4160-a47c-31d0af334461',
            name: 'American Eagle 2025',
            description: 'Investment gold coin from USA',
            purchasePrice: Money::of(amount: 284200, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 33.93,
            purity: 91.67,
            nominal: 50,
            country: Country::USA,
            year: 2025,
            purchaseDate: '2025-01-30T16:32:57+02:00',
        );

        yield self::coin(
            id: 'b75dea8f-05ab-48d1-9c53-f058eb8bea10',
            name: 'Krugerrand 2025',
            description: 'Investment gold coin from SAR',
            purchasePrice: Money::of(amount: 276500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 33.93,
            purity: 91.67,
            nominal: 1,
            country: Country::SouthAfrica,
            year: 2025,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: '168f900a-bcac-45a9-a853-e6a9ecc096c6',
            name: 'Australian Kangaroo 2023',
            description: 'Investment gold coin from Australia',
            purchasePrice: Money::of(amount: 275500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::Australia,
            year: 2023,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: '97c39fc8-4a02-497d-be2f-33ad8b6ed641',
            name: 'Krugerrand 2025',
            description: 'Investment gold coin from SAR',
            purchasePrice: Money::of(amount: 276500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 33.93,
            purity: 91.67,
            nominal: 1,
            country: Country::SouthAfrica,
            year: 2025,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: '161eb093-d0d8-441d-b398-3311a4021e6e',
            name: 'Australian Kangaroo 2023',
            description: 'Investment gold coin from Australia',
            purchasePrice: Money::of(amount: 275500, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::Australia,
            year: 2023,
            purchaseDate: '2025-01-16T14:29:56+02:00',
        );

        yield self::coin(
            id: '0da0c9d7-3f4d-42bd-81fc-2860bdd9ff60',
            name: 'Australian Kangaroo 2025',
            description: 'Investment gold coin from Australia',
            purchasePrice: Money::of(amount: 291000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 100,
            country: Country::Australia,
            year: 2025,
            purchaseDate: '2025-02-13T12:22:44+02:00',
        );

        yield self::coin(
            id: '71e114f8-92e8-4f48-b0a3-4507547f83da',
            name: 'American Eagle 1986',
            description: 'Investment gold coin from USA',
            purchasePrice: Money::of(amount: 144000, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 16.966,
            purity: 91.67,
            nominal: 50,
            country: Country::USA,
            year: 1986,
            purchaseDate: '2024-12-12T10:37:28+02:00',
        );

        yield self::coin(
            id: 'c372defb-4a48-40f4-9ceb-a6b5beaef273',
            name: 'Maple Leaf 2021',
            description: 'Investment gold coin from Canada',
            purchasePrice: Money::of(amount: 289600, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: Country::Canada,
            year: 2021,
            purchaseDate: '2025-01-02T10:32:54+02:00',
        );

        yield self::coin(
            id: '40d6bc16-839e-4950-ae86-a88c0d0f7339',
            name: 'Maple Leaf 2025',
            description: 'Investment gold coin from Canada',
            purchasePrice: Money::of(amount: 286900, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 31.1035,
            purity: 99.99,
            nominal: 50,
            country: Country::Canada,
            year: 2025,
            purchaseDate: '2025-02-13T12:14:00+02:00',
        );

        yield self::coin(
            id: '06aa53c7-ea40-4ee9-a870-eac00c835182',
            name: 'Australian Kangaroo 2021',
            description: 'Investment gold coin from Australia',
            purchasePrice: Money::of(amount: 66600, currency: 'EUR'),
            metal: Metal::Gold,
            weight: 7.775875,
            purity: 99.99,
            nominal: 25,
            country: Country::Australia,
            year: 2021,
            purchaseDate: '2024-12-06T13:14:00+02:00',
        );
    }

    /**
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     */
    private static function coin(
        string $id,
        string $name,
        string $description,
        Money $purchasePrice,
        Metal $metal,
        float $weight,
        float $purity,
        int $nominal,
        Country $country,
        int $year,
        string $purchaseDate,
    ): Coin {
        return new Coin(
            id: Id::fromString($id),
            name: $name,
            description: $description,
            purchasePrice: $purchasePrice,
            metal: $metal,
            weight: Weight::grams($weight),
            purity: Purity::percent($purity),
            nominal: $nominal,
            country: $country,
            year: $year,
            purchaseDate: new \DateTimeImmutable($purchaseDate),
            version: Version::initial(),
        );
    }
}

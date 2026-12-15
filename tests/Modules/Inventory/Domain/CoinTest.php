<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Domain;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CoinTest extends TestCase
{
    #[Test]
    public function knowsItsPureMetalAndFineness(): void
    {
        $eagle = CoinFixture::eagle();

        self::assertEqualsWithDelta(31.103631, $eagle->pureMetalWeight()->grams, 0.0000001);
        self::assertSame(22, $eagle->karat()->value);
        self::assertSame(24, CoinFixture::mapleLeaf()->karat()->value);
    }

    #[Test]
    public function valuesItsMetalRoundedOnceToTheMinorUnit(): void
    {
        $value = CoinFixture::mapleLeaf()->metalValue(Money::of(amount: 2000, currency: 'EUR'));

        self::assertSame(62194, $value->amount);
        self::assertSame('EUR', $value->currency);
    }

    /**
     * @return iterable<string, array{string, float, float}>
     */
    public static function impossibleCoins(): iterable
    {
        yield 'no name' => [' ', 31.1, 99.99];
        yield 'weighs nothing' => ['Coin', 0.0, 99.99];
        yield 'too little metal for a karat' => ['Coin', 31.1, 2.0];
    }

    #[Test]
    #[DataProvider('impossibleCoins')]
    public function refusesAnImpossibleCoin(string $name, float $weight, float $purity): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Coin(
            id: Id::fromString(CoinFixture::EAGLE),
            name: $name,
            description: '',
            purchasePrice: Money::of(amount: 100, currency: 'EUR'),
            metal: Metal::Gold,
            weight: Weight::grams($weight),
            purity: Purity::percent($purity),
            nominal: 1,
            country: Country::USA,
            year: 2020,
            purchaseDate: new \DateTimeImmutable('2020-01-01'),
            version: Version::initial(),
        );
    }
}

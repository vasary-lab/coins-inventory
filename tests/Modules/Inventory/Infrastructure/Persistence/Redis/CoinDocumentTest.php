<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Infrastructure\Persistence\Redis;

use App\Modules\Inventory\Infrastructure\Persistence\Redis\CoinDocument;
use App\Shared\Domain\Version;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class CoinDocumentTest extends TestCase
{
    /**
     * A document as the inventory stored it before the migration (Symfony serializer, snake_case keys, no version).
     */
    private const string LEGACY = '{"id":"02b7de8f-8e45-5c11-82bc-b38ecf671a55","name":"Maple Leaf",'
        . '"description":"Iconic Canadian gold coin","purchase_price":"1900.00","purchase_currency":"EUR",'
        . '"metal":"gold","weight":31.1,"purity":99.99,"nominal":50,"country":"australia","year":2022,'
        . '"purchase_date":"2023-10-20T09:45:00+02:00","created_at":"2025-02-01T10:00:00+00:00"}';

    #[Test]
    public function writesTheFormatOfTheStoredCoinsWithTheVersion(): void
    {
        $document = new CoinDocument(new MockClock(now: '2025-02-01 10:00:00', timezone: 'UTC'));

        self::assertSame(
            \substr(self::LEGACY, 0, -1) . ',"version":3}',
            $document->encode(coin: CoinFixture::mapleLeaf(), version: Version::fromInt(3)),
        );
    }

    #[Test]
    public function readsACoinStoredBeforeTheMigration(): void
    {
        $coin = new CoinDocument(new MockClock)->decode(self::LEGACY);

        self::assertEquals(CoinFixture::mapleLeaf(Version::fromInt(1)), $coin);
    }

    #[Test]
    public function readsTheStoredVersion(): void
    {
        $json = \substr(self::LEGACY, 0, -1) . ',"version":7}';

        self::assertSame(7, new CoinDocument(new MockClock)->decode($json)->version->value);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function prices(): iterable
    {
        yield 'two places' => ['2862.00', 286200];
        yield 'cents are kept' => ['2862.55', 286255];
        yield 'one place' => ['2862.5', 286250];
        yield 'no places' => ['2862', 286200];
    }

    #[Test]
    #[DataProvider('prices')]
    public function readsThePriceExactly(string $price, int $minorUnits): void
    {
        $json = \str_replace('"purchase_price":"1900.00"', \sprintf('"purchase_price":"%s"', $price), self::LEGACY);

        self::assertSame($minorUnits, new CoinDocument(new MockClock)->decode($json)->purchasePrice->amount);
    }

    #[Test]
    public function readsAWholeWeightWrittenAsAnInteger(): void
    {
        $json = \str_replace('"weight":31.1', '"weight":31', self::LEGACY);

        self::assertSame(31.0, new CoinDocument(new MockClock)->decode($json)->weight->grams);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unreadable(): iterable
    {
        yield 'not JSON' => ['{'];
        yield 'not an object' => ['"coin"'];
        yield 'missing name' => [\str_replace('"name":"Maple Leaf",', '', self::LEGACY)];
        yield 'unknown country' => [\str_replace('"australia"', '"atlantis"', self::LEGACY)];
        yield 'price with a comma' => [\str_replace('"1900.00"', '"1900,00"', self::LEGACY)];
    }

    #[Test]
    #[DataProvider('unreadable')]
    public function refusesADocumentThatIsNotACoin(string $json): void
    {
        $this->expectException(\UnexpectedValueException::class);

        new CoinDocument(new MockClock)->decode($json);
    }
}

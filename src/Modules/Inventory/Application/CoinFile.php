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
 * Reads coins from a JSON file in `Resources/data/`: a list of rows shaped like `CoinRow`. The file is the single
 * format of the fixed collections (PreparedCollection, PreviewCollection); weight is the weight of the whole coin and
 * purity the share of metal in it.
 *
 * @phpstan-type CoinRow array{
 *     id: string,
 *     name: string,
 *     description: string,
 *     purchasePrice: int,
 *     currency: string,
 *     metal: string,
 *     weight: float,
 *     purity: float,
 *     nominal: int,
 *     country: string,
 *     year: int,
 *     purchaseDate: string,
 * }
 */
final readonly class CoinFile
{
    private const string DIRECTORY = __DIR__ . '/../Resources/data/';

    /**
     * @param string $name file name in `Resources/data/`
     * @return \Generator<int, Coin>
     * @throws \DateMalformedStringException
     * @throws \InvalidArgumentException
     * @throws \JsonException
     * @throws \ValueError when the file names an unknown metal or country
     */
    public static function read(string $name): \Generator
    {
        $json = \file_get_contents(self::DIRECTORY . $name);

        if (false === $json) {
            throw new \InvalidArgumentException(\sprintf('The coin file "%s" cannot be read', $name));
        }

        /** @var list<CoinRow> $rows */
        $rows = \json_decode($json, associative: true, flags: \JSON_THROW_ON_ERROR);

        foreach ($rows as $row) {
            yield new Coin(
                id: Id::fromString($row['id']),
                name: $row['name'],
                description: $row['description'],
                purchasePrice: Money::of(amount: $row['purchasePrice'], currency: $row['currency']),
                metal: Metal::from($row['metal']),
                weight: Weight::grams($row['weight']),
                purity: Purity::percent($row['purity']),
                nominal: $row['nominal'],
                country: Country::from($row['country']),
                year: $row['year'],
                purchaseDate: new \DateTimeImmutable($row['purchaseDate']),
                version: Version::initial(),
            );
        }
    }
}

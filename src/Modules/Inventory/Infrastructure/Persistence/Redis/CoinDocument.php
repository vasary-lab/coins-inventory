<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Infrastructure\Persistence\Redis;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;
use Psr\Clock\ClockInterface;

/**
 * The stored JSON of a coin. Its keys and formats are those of the documents already in Redis:
 * snake_case keys, the price as a decimal string with two places ("2862.00"), dates in ISO 8601 with offset.
 * "version" was added later; documents without it read as version 1. Changing the rest means migrating the stored coins.
 */
final readonly class CoinDocument
{
    /**
     * Documents stored before versions existed have no "version": they were saved, so they read as version 1.
     */
    private const int LEGACY_VERSION = 1;

    private const string AMOUNT = '/^(\d+)(?:\.(\d{1,2}))?$/';

    public function __construct(private ClockInterface $clock)
    {
    }

    /**
     * @throws \JsonException
     */
    public function encode(Coin $coin, Version $version): string
    {
        return \json_encode(
            [
                'id' => (string)$coin->id,
                'name' => $coin->name,
                'description' => $coin->description,
                'purchase_price' => \sprintf('%d.%02d', \intdiv($coin->purchasePrice->amount, 100), $coin->purchasePrice->amount % 100),
                'purchase_currency' => $coin->purchasePrice->currency,
                'metal' => $coin->metal->value,
                'weight' => $coin->weight->grams,
                'purity' => $coin->purity->percent,
                'nominal' => $coin->nominal,
                'country' => $coin->country->value,
                'year' => $coin->year,
                'purchase_date' => $coin->purchaseDate->format(\DATE_ATOM),
                'created_at' => $this->clock->now()->format(\DATE_ATOM),
                'version' => $version->value,
            ],
            \JSON_THROW_ON_ERROR | \JSON_PRESERVE_ZERO_FRACTION | \JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @throws \UnexpectedValueException when the document is not a readable coin
     */
    public function decode(string $json): Coin
    {
        try {
            $data = \json_decode($json, true, flags: \JSON_THROW_ON_ERROR);

            if (!\is_array($data)) {
                throw new \UnexpectedValueException('A stored coin is a JSON object');
            }

            return new Coin(
                id: Id::fromString(self::string(data: $data, key: 'id')),
                name: self::string(data: $data, key: 'name'),
                description: self::string(data: $data, key: 'description'),
                purchasePrice: Money::of(
                    amount: self::minorUnits(self::string(data: $data, key: 'purchase_price')),
                    currency: self::string(data: $data, key: 'purchase_currency'),
                ),
                metal: Metal::from(self::string(data: $data, key: 'metal')),
                weight: Weight::grams(self::float(data: $data, key: 'weight')),
                purity: Purity::percent(self::float(data: $data, key: 'purity')),
                nominal: self::int(data: $data, key: 'nominal'),
                country: Country::from(self::string(data: $data, key: 'country')),
                year: self::int(data: $data, key: 'year'),
                purchaseDate: new \DateTimeImmutable(self::string(data: $data, key: 'purchase_date')),
                version: Version::fromInt(\array_key_exists('version', $data) ? self::int(data: $data, key: 'version') : self::LEGACY_VERSION),
            );
        } catch (\DateMalformedStringException | \InvalidArgumentException | \JsonException | \ValueError $exception) {
            throw new \UnexpectedValueException(
                message: 'A stored coin cannot be read: ' . $exception->getMessage(),
                previous: $exception,
            );
        }
    }

    /**
     * "2862.00" → 286200; "2862.5" → 286250; "2862" → 286200.
     *
     * @throws \InvalidArgumentException
     */
    private static function minorUnits(string $decimal): int
    {
        if (1 !== \preg_match(self::AMOUNT, $decimal, $parts)) {
            throw new \InvalidArgumentException(\sprintf('"%s" is not a decimal amount', $decimal));
        }

        return (int)$parts[1] * 100 + (int)\str_pad($parts[2] ?? '', 2, '0');
    }

    /**
     * @param array<mixed> $data
     * @throws \InvalidArgumentException
     */
    private static function string(array $data, string $key): string
    {
        return \is_string($data[$key] ?? null)
            ? $data[$key]
            : throw new \InvalidArgumentException(\sprintf('"%s" is not a string', $key));
    }

    /**
     * @param array<mixed> $data
     * @throws \InvalidArgumentException
     */
    private static function int(array $data, string $key): int
    {
        return \is_int($data[$key] ?? null)
            ? $data[$key]
            : throw new \InvalidArgumentException(\sprintf('"%s" is not an integer', $key));
    }

    /**
     * @param array<mixed> $data
     * @throws \InvalidArgumentException
     */
    private static function float(array $data, string $key): float
    {
        $value = $data[$key] ?? null;

        return \is_int($value) || \is_float($value)
            ? (float)$value
            : throw new \InvalidArgumentException(\sprintf('"%s" is not a number', $key));
    }
}

<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Contracts\Dto\CoinCriteria;
use Symfony\Component\HttpFoundation\Request;

/**
 * The filter above the table as the address carries it: every value as entered (so the form shows it back), what
 * could be read of it as criteria, and what could not. An unreadable value does not filter and is reported.
 * Prices are entered in major units like in the coin form ("2765,50"), dates as YYYY-MM-DD.
 */
final readonly class CoinFilter
{
    public const array FIELDS = ['purchased_from', 'purchased_to', 'price_from', 'price_to', 'nominal'];

    private const string PRICE = '/^\s*(\d+)(?:[.,](\d{1,2}))?\s*$/';

    private const string INTEGER = '/^\s*\d+\s*$/';

    /**
     * @param array<string, string> $values field => as entered, every field present
     * @param array<string, string> $errors field (or "range") => message key of the "inventory" domain
     */
    private function __construct(public array $values, public array $errors, public CoinCriteria $criteria)
    {
    }

    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException when a field of the address is not text
     */
    public static function fromRequest(Request $request): self
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $values[$field] = \trim($request->query->getString($field));
        }

        $errors = [];
        $from = self::day(value: $values['purchased_from'], field: 'purchased_from', errors: $errors);
        $to = self::day(value: $values['purchased_to'], field: 'purchased_to', errors: $errors);
        $priceFrom = self::price(value: $values['price_from'], field: 'price_from', errors: $errors);
        $priceTo = self::price(value: $values['price_to'], field: 'price_to', errors: $errors);
        $nominal = '' === $values['nominal']
            ? null
            : (1 === \preg_match(self::INTEGER, $values['nominal']) ? (int)$values['nominal'] : null);

        if ('' !== $values['nominal'] && null === $nominal) {
            $errors['nominal'] = 'filter.error.nominal';
        }

        if (null !== $from && null !== $to && $from > $to) {
            $errors['purchased_to'] = 'filter.error.range';
            $from = $to = null;
        }

        if (null !== $priceFrom && null !== $priceTo && $priceFrom > $priceTo) {
            $errors['price_to'] = 'filter.error.range';
            $priceFrom = $priceTo = null;
        }

        return new self(
            values: $values,
            errors: $errors,
            criteria: new CoinCriteria(purchasedFrom: $from, purchasedTo: $to, priceFrom: $priceFrom, priceTo: $priceTo, nominal: $nominal),
        );
    }

    /**
     * Whether anything was entered, readable or not.
     */
    public function isActive(): bool
    {
        return [] !== \array_filter($this->values, static fn (string $value): bool => '' !== $value);
    }

    /**
     * The entered values for an address: the fields that are not empty.
     *
     * @return array<string, string>
     */
    public function query(): array
    {
        return \array_filter($this->values, static fn (string $value): bool => '' !== $value);
    }

    /**
     * @param array<string, string> $errors
     */
    private static function day(string $value, string $field, array &$errors): ?string
    {
        if ('' === $value) {
            return null;
        }

        $day = \DateTimeImmutable::createFromFormat(format: '!Y-m-d', datetime: $value);

        if (false === $day || $day->format('Y-m-d') !== $value) {
            $errors[$field] = 'filter.error.date';

            return null;
        }

        return $value;
    }

    /**
     * @param array<string, string> $errors
     * @return int|null minor units
     */
    private static function price(string $value, string $field, array &$errors): ?int
    {
        if ('' === $value) {
            return null;
        }

        if (1 !== \preg_match(self::PRICE, $value, $parts)) {
            $errors[$field] = 'filter.error.price';

            return null;
        }

        return (int)$parts[1] * 100 + (int)\str_pad($parts[2] ?? '', 2, '0');
    }
}

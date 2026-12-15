<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Presentation\Input\CoinInput;
use Symfony\Component\HttpFoundation\Request;

/**
 * The coin form as the browser sends it: every field as entered, so an invalid form comes back exactly as it was
 * typed. The price is entered in major units ("2862.50"), decimals with a point or a comma. The rules are those of
 * CoinInput, shared with the API; what cannot even be read as a number is reported here.
 */
final readonly class CoinForm
{
    public const array FIELDS = [
        'name',
        'description',
        'metal',
        'country',
        'year',
        'nominal',
        'weight',
        'purity',
        'purchasePrice',
        'purchaseCurrency',
        'purchaseDate',
    ];

    private const string DECIMAL = '/^\s*(\d+)(?:[.,](\d{1,2}))?\s*$/';

    private const string NUMBER = '/^\s*\d+(?:[.,]\d+)?\s*$/';

    private const string INTEGER = '/^\s*-?\d+\s*$/';

    /**
     * @param array<string, string> $values field => as entered
     */
    private function __construct(public array $values)
    {
    }

    public static function empty(): self
    {
        return new self(\array_merge(\array_fill_keys(self::FIELDS, ''), [
            'metal' => 'gold',
            'purchaseCurrency' => 'EUR',
            'purity' => '99.99',
        ]));
    }

    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     */
    public static function submitted(Request $request): self
    {
        $values = [];

        foreach (self::FIELDS as $field) {
            $values[$field] = \trim($request->request->getString($field));
        }

        return new self($values);
    }

    public static function of(CoinDto $coin): self
    {
        return new self([
            'name' => $coin->name,
            'description' => $coin->description,
            'metal' => $coin->metal,
            'country' => $coin->country,
            'year' => (string)$coin->year,
            'nominal' => (string)$coin->nominal,
            'weight' => self::plain($coin->weight),
            'purity' => self::plain($coin->purity),
            'purchasePrice' => \sprintf('%d.%02d', \intdiv($coin->purchasePrice, 100), $coin->purchasePrice % 100),
            'purchaseCurrency' => $coin->purchaseCurrency,
            'purchaseDate' => \substr($coin->purchaseDate, 0, 10),
        ]);
    }

    /**
     * Fields that cannot be read as the numbers they stand for, with a message key of the "inventory" domain.
     *
     * @return array<string, string>
     */
    public function unreadable(): array
    {
        $errors = [];

        foreach (['year' => self::INTEGER, 'nominal' => self::INTEGER] as $field => $pattern) {
            if (1 === \preg_match($pattern, $this->values[$field])) {
                continue;
            }

            $errors[$field] = 'form.error.integer';
        }

        foreach (['weight', 'purity'] as $field) {
            if (1 === \preg_match(self::NUMBER, $this->values[$field])) {
                continue;
            }

            $errors[$field] = 'form.error.number';
        }

        if (1 !== \preg_match(self::DECIMAL, $this->values['purchasePrice'])) {
            $errors['purchasePrice'] = 'form.error.price';
        }

        return $errors;
    }

    /**
     * The form as CoinInput; a field that unreadable() reports reads as 0.
     */
    public function input(): CoinInput
    {
        \preg_match(self::DECIMAL, $this->values['purchasePrice'], $price);

        return new CoinInput(
            name: $this->values['name'],
            description: $this->values['description'],
            purchasePrice: (int)($price[1] ?? 0) * 100 + (int)\str_pad($price[2] ?? '', 2, '0'),
            purchaseCurrency: \strtoupper($this->values['purchaseCurrency']),
            metal: $this->values['metal'],
            weight: self::number($this->values['weight']),
            purity: self::number($this->values['purity']),
            nominal: (int)$this->values['nominal'],
            country: $this->values['country'],
            year: (int)$this->values['year'],
            purchaseDate: $this->values['purchaseDate'],
        );
    }

    private static function number(string $value): float
    {
        return (float)\str_replace(',', '.', $value);
    }

    /**
     * 31.1035 → "31.1035", 31.0 → "31": the shortest form that reads back the same.
     */
    private static function plain(float $value): string
    {
        return \rtrim(\rtrim(\sprintf('%.6F', $value), '0'), '.');
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Presentation\Form\CoinForm;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class CoinFormTest extends TestCase
{
    private const array VALID = [
        'name' => ' Maple Leaf ',
        'description' => 'Canadian gold',
        'metal' => 'gold',
        'country' => 'canada',
        'year' => '2021',
        'nominal' => '50',
        'weight' => '31,1035',
        'purity' => '99.99',
        'purchasePrice' => '2896,5',
        'purchaseCurrency' => 'eur',
        'purchaseDate' => '2025-01-02',
    ];

    #[Test]
    public function readsWhatThePersonTyped(): void
    {
        $form = CoinForm::submitted(new Request(request: self::VALID));

        self::assertSame([], $form->unreadable());
        $input = $form->input();
        self::assertSame('Maple Leaf', $input->name);
        self::assertSame(289650, $input->purchasePrice);
        self::assertSame('EUR', $input->purchaseCurrency);
        self::assertSame(31.1035, $input->weight);
        self::assertSame(99.99, $input->purity);
        self::assertSame(2021, $input->year);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unreadable(): iterable
    {
        yield 'a price with three decimals' => ['purchasePrice', '10.005'];
        yield 'a price in words' => ['purchasePrice', 'ten'];
        yield 'a fractional year' => ['year', '2021.5'];
        yield 'a weight with a unit' => ['weight', '31 g'];
        yield 'an empty purity' => ['purity', ''];
    }

    #[Test]
    #[DataProvider('unreadable')]
    public function reportsWhatIsNotANumber(string $field, string $value): void
    {
        $form = CoinForm::submitted(new Request(request: [$field => $value] + self::VALID));

        self::assertArrayHasKey($field, $form->unreadable());
    }

    #[Test]
    public function fillsTheFormFromAStoredCoin(): void
    {
        $form = CoinForm::of(new CoinDto(
            id: '0193ce8c-5e87-7f73-81de-b17ef561d33c',
            name: 'Britannia',
            description: '',
            purchasePrice: 155005,
            purchaseCurrency: 'GBP',
            metal: 'gold',
            weight: 31.0,
            purity: 99.99,
            nominal: 100,
            country: 'unitedKingdom',
            year: 2024,
            purchaseDate: '2023-12-01T00:15:00+02:00',
            karats: 24,
            pureMetalWeight: 30.9969,
            marketValue: 0,
            version: 3,
        ));

        self::assertSame('1550.05', $form->values['purchasePrice']);
        self::assertSame('31', $form->values['weight']);
        self::assertSame('99.99', $form->values['purity']);
        self::assertSame('2023-12-01', $form->values['purchaseDate']);
    }
}

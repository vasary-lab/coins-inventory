<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Presentation\Form\CoinFilter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class CoinFilterTest extends TestCase
{
    #[Test]
    public function readsWhatWasEntered(): void
    {
        $filter = CoinFilter::fromRequest(new Request(query: [
            'purchased_from' => '2025-01-01',
            'purchased_to' => '2025-02-28',
            'price_from' => '2765,5',
            'price_to' => '3000',
            'nominal' => '50',
        ]));

        self::assertSame([], $filter->errors);
        self::assertTrue($filter->isActive());
        self::assertSame('2025-01-01', $filter->criteria->purchasedFrom);
        self::assertSame('2025-02-28', $filter->criteria->purchasedTo);
        self::assertSame(276550, $filter->criteria->priceFrom);
        self::assertSame(300000, $filter->criteria->priceTo);
        self::assertSame(50, $filter->criteria->nominal);
    }

    #[Test]
    public function nothingEnteredIsNoFilter(): void
    {
        $filter = CoinFilter::fromRequest(new Request);

        self::assertFalse($filter->isActive());
        self::assertTrue($filter->criteria->isEmpty());
        self::assertSame([], $filter->query());
    }

    #[Test]
    public function theAddressKeepsOnlyWhatWasEntered(): void
    {
        $filter = CoinFilter::fromRequest(new Request(query: ['price_from' => ' 100 ', 'nominal' => '']));

        self::assertSame(['price_from' => '100'], $filter->query());
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function unreadable(): iterable
    {
        yield 'a date in the wrong order of parts' => [['purchased_from' => '15.11.2025'], 'purchased_from'];
        yield 'a day that does not exist' => [['purchased_to' => '2025-02-30'], 'purchased_to'];
        yield 'a price with three decimals' => [['price_from' => '10.005'], 'price_from'];
        yield 'a price in words' => [['price_to' => 'ten'], 'price_to'];
        yield 'a fractional nominal' => [['nominal' => '2.5'], 'nominal'];
        yield 'a negative nominal' => [['nominal' => '-1'], 'nominal'];
    }

    /**
     * @param array<string, string> $query
     */
    #[Test]
    #[DataProvider('unreadable')]
    public function anUnreadableValueDoesNotFilterAndIsReported(array $query, string $field): void
    {
        $filter = CoinFilter::fromRequest(new Request(query: $query));

        self::assertArrayHasKey($field, $filter->errors);
        self::assertTrue($filter->criteria->isEmpty());
        self::assertTrue($filter->isActive(), 'what was entered is shown back');
    }

    #[Test]
    public function aRangeThatEndsBeforeItStartsIsNotApplied(): void
    {
        $filter = CoinFilter::fromRequest(new Request(query: [
            'purchased_from' => '2025-03-01',
            'purchased_to' => '2025-01-01',
            'price_from' => '500',
            'price_to' => '100',
        ]));

        self::assertSame(['purchased_to' => 'filter.error.range', 'price_to' => 'filter.error.range'], $filter->errors);
        self::assertTrue($filter->criteria->isEmpty());
    }
}

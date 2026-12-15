<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Form;

use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use App\Modules\Inventory\Presentation\Form\CoinSorting;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class CoinSortingTest extends TestCase
{
    #[Test]
    public function readsTheColumnAndTheDirection(): void
    {
        $sorting = CoinSorting::fromRequest(new Request(query: ['sort' => 'purchase_price', 'dir' => 'desc']));

        self::assertSame(CoinOrder::PurchasePrice, $sorting->order);
        self::assertTrue($sorting->descending);
        self::assertFalse($sorting->isDefault());
        self::assertSame(['sort' => 'purchase_price', 'dir' => 'desc'], $sorting->query());
    }

    /**
     * @return iterable<string, array{array<string, string>}>
     */
    public static function defaults(): iterable
    {
        yield 'nothing' => [[]];
        yield 'an unknown column' => [['sort' => 'colour', 'dir' => 'desc']];
        yield 'an unknown direction' => [['sort' => 'name', 'dir' => 'sideways']];
        yield 'name ascending' => [['sort' => 'name', 'dir' => 'asc']];
        yield 'a direction only' => [['dir' => 'desc']];
    }

    /**
     * @param array<string, string> $query
     */
    #[Test]
    #[DataProvider('defaults')]
    public function withoutAKnownColumnItIsTheNameAscending(array $query): void
    {
        $sorting = CoinSorting::fromRequest(new Request(query: $query));

        self::assertSame(CoinOrder::Name, $sorting->order);
        self::assertFalse($sorting->descending);
    }

    #[Test]
    public function anUnknownDirectionIsAscending(): void
    {
        $sorting = CoinSorting::fromRequest(new Request(query: ['sort' => 'year', 'dir' => 'sideways']));

        self::assertSame(CoinOrder::Year, $sorting->order);
        self::assertFalse($sorting->descending);
    }

    #[Test]
    public function aClickOnTheSortedColumnReversesItAndOnAnotherStartsAscending(): void
    {
        $byPrice = CoinSorting::fromRequest(new Request(query: ['sort' => 'purchase_price', 'dir' => 'asc']));

        self::assertSame(['sort' => 'purchase_price', 'dir' => 'desc'], $byPrice->toggled('purchase_price'));
        self::assertSame(['sort' => 'year', 'dir' => 'asc'], $byPrice->toggled('year'));
        self::assertTrue($byPrice->isBy('purchase_price'));
        self::assertFalse($byPrice->isBy('year'));
        self::assertSame(['sort' => 'name', 'dir' => 'desc'], CoinSorting::fromRequest(new Request)->toggled('name'));
    }
}

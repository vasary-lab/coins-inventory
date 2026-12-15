<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Domain\Coin;
use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Modules\Inventory\Domain\ValueObject\Country;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Domain\ValueObject\Purity;
use App\Modules\Inventory\Domain\ValueObject\Weight;
use App\Shared\Domain\Id;
use App\Shared\Domain\Money;
use App\Shared\Domain\Version;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;

final class CoinsPageTest extends RedisWebTestCase
{
    #[Test]
    public function anEmptyCollectionSaysSo(): void
    {
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'h1', text: 'Монеты');
        self::assertSelectorTextContains(selector: 'main', text: 'Пока нет монет');
        self::assertSelectorExists(selector: 'nav a[aria-current="page"]');
        self::assertSelectorTextContains(selector: 'nav', text: 'Viktor');
    }

    #[Test]
    public function showsTheGoldInPureGramsAndWhatItIsWorth(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'section[aria-label="Сводка по коллекции"]', text: 'Золото в коллекции');
        self::assertSelectorTextContains(selector: 'section', text: '77,75');
        self::assertSelectorTextContains(selector: 'section', text: 'чистый металл');
        self::assertSelectorTextContains(selector: 'section', text: 'Цена грамма: золото');
        self::assertSelectorTextContains(selector: 'section', text: '20,00');
        self::assertSelectorTextContains(selector: 'section', text: 'В среднем куплено по');
        self::assertSelectorTextContains(selector: 'section', text: 'Рыночная цена сегодня · XAUS');
    }

    #[Test]
    public function withoutAQuoteTheWidgetsSayWhy(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->xaus()->goDown();
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'section', text: 'Нет котировки');
    }

    #[Test]
    public function chartsThePriceOfAGramWithAPeriodSwitch(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?period=3m');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'section', text: 'Динамика цены грамма: золото');
        self::assertSelectorExists(selector: 'canvas[data-controller~="symfony--ux-chartjs--chart"]');
        self::assertSelectorExists(selector: '[data-controller="price-chart"][data-price-chart-currency-value="EUR"]');
        self::assertSelectorTextContains(selector: 'section', text: 'Источник: XAUS');
        self::assertSame('3 мес.', \trim($crawler->filter('nav[aria-label="Период графика"] a[aria-current="true"]')->text()));
        self::assertCount(5, $crawler->filter('nav[aria-label="Период графика"] a'));
        $view = \json_decode((string)$crawler->filter('canvas')->attr('data-symfony--ux-chartjs--chart-view-value'), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($view);
        $data = $view['data'] ?? null;
        self::assertIsArray($data);
        $datasets = $data['datasets'] ?? null;
        self::assertIsArray($datasets);
        self::assertSame(['Цена грамма', 'Куплено в среднем'], \array_column($datasets, 'label'));
        self::assertIsArray($data['labels'] ?? null);
        self::assertCount(30, $data['labels']);
    }

    #[Test]
    public function anUnknownPeriodFallsBackToAYear(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?period=forever');

        self::assertResponseIsSuccessful();
        self::assertSame('Год', \trim($crawler->filter('nav[aria-label="Период графика"] a[aria-current="true"]')->text()));
    }

    #[Test]
    public function withoutAHistoryTheChartSaysSoAndTheRestStillShows(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->xaus()->goDown();
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists(selector: 'canvas');
        self::assertSelectorTextContains(selector: 'section', text: 'Истории цен нет');
        self::assertSelectorTextContains(selector: 'tbody', text: 'Golden Eagle');
    }

    #[Test]
    public function filtersTheTableByPurchaseDatePriceAndNominal(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $byDate = $this->client->request(method: 'GET', uri: '/?purchased_from=2023-11-01&purchased_to=2023-11-30');
        self::assertSame(['Golden Eagle'], self::names($byDate));
        self::assertSelectorTextContains(selector: 'h1 + p', text: '1 из 3');

        $byPrice = $this->client->request(method: 'GET', uri: '/?price_from=1600&price_to=2000');
        self::assertSame(['Maple Leaf'], self::names($byPrice));

        $byNominal = $this->client->request(method: 'GET', uri: '/?nominal=50');
        self::assertSame(['Britannia 1/2 oz Gold', 'Maple Leaf'], self::names($byNominal));
        self::assertSelectorTextContains(selector: 'tfoot', text: 'Итого по выбранным');
    }

    #[Test]
    public function aClickOnAHeaderOrdersTheTableAndAnotherClickReversesIt(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');
        self::assertSame(['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf'], self::names($crawler));

        $byPrice = $this->client->click($crawler->selectLink('Цена покупки')->link());
        self::assertSame(['Britannia 1/2 oz Gold', 'Maple Leaf', 'Golden Eagle'], self::names($byPrice));
        self::assertSame('ascending', $byPrice->filter('th[aria-sort]')->attr('aria-sort'));

        $reversed = $this->client->click($byPrice->selectLink('Цена покупки')->link());
        self::assertSame(['Golden Eagle', 'Maple Leaf', 'Britannia 1/2 oz Gold'], self::names($reversed));
        self::assertSame('descending', $reversed->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertCount(1, $reversed->filter('th[aria-sort]'));
    }

    #[Test]
    public function countryYearAndNominalAreColumnsOfTheirOwnAndOrderTheTable(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');
        self::assertSame(
            [
                'Название',
                'Страна',
                'Год',
                'Номинал',
                'Металл',
                'Чистый металл',
                'Дата покупки',
                'Цена покупки',
                'Стоимость по металлу',
                'Действия',
            ],
            \array_map('trim', $crawler->filter('thead th')->each(static fn (Crawler $node): string => $node->text())),
        );

        $byYear = $this->client->request(method: 'GET', uri: '/?sort=year&dir=desc');
        self::assertSame(['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf'], self::names($byYear));

        $byNominal = $this->client->request(method: 'GET', uri: '/?sort=nominal');
        self::assertSame(['Golden Eagle', 'Britannia 1/2 oz Gold', 'Maple Leaf'], self::names($byNominal));
    }

    #[Test]
    public function countriesAreOrderedByTheirNamesInTheLanguageOfThePage(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $ru = $this->client->request(method: 'GET', uri: '/?sort=country');
        // Австралия (Maple Leaf), Великобритания (Britannia), США (Eagle)
        self::assertSame(['Maple Leaf', 'Britannia 1/2 oz Gold', 'Golden Eagle'], self::names($ru));

        $descending = $this->client->request(method: 'GET', uri: '/?sort=country&dir=desc');
        self::assertSame(['Golden Eagle', 'Britannia 1/2 oz Gold', 'Maple Leaf'], self::names($descending));
    }

    #[Test]
    public function theSortingSurvivesTheFilterAndThePeriodSwitchAndTheirsTheSorting(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?sort=purchase_price&dir=desc&nominal=50&period=3m');

        self::assertSame(['Maple Leaf', 'Britannia 1/2 oz Gold'], self::names($crawler));
        self::assertSame('desc', $crawler->filter('form[aria-label="Фильтр монет"] input[name="dir"]')->attr('value'));
        self::assertStringContainsString('sort=purchase_price', (string)$crawler->filter('nav[aria-label="Период графика"] a')->first()->attr('href'));
        $header = (string)$crawler->filter('thead')->selectLink('Год')->link()->getUri();
        self::assertStringContainsString('nominal=50', $header);
        self::assertStringContainsString('period=3m', $header);
        self::assertStringContainsString('sort=year', $header);
    }

    #[Test]
    public function theFilterShowsWhatWasEnteredAndTheNominalsToChooseFrom(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?price_from=1600&nominal=50&period=6m');

        self::assertInputValueSame(fieldName: 'price_from', expectedValue: '1600');
        self::assertSame(['', '1', '50'], $crawler->filter('select[name="nominal"] option')->each(static fn ($node): string => (string)$node->attr('value')));
        self::assertSame('50', $crawler->filter('select[name="nominal"] option[selected]')->attr('value'));
        self::assertSame('6m', $crawler->filter('form[aria-label="Фильтр монет"] input[name="period"]')->attr('value'));
        self::assertStringContainsString('price_from=1600', (string)$crawler->filter('nav[aria-label="Период графика"] a')->first()->attr('href'));
    }

    #[Test]
    public function anUnreadableFilterIsReportedAndDoesNotHideTheCoins(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?price_from=lots');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: '[role="alert"]', text: 'введите сумму');
        self::assertCount(3, $crawler->filter('tbody tr'));
    }

    #[Test]
    public function aFilterThatMatchesNothingSaysSoAndCanBeReset(): void
    {
        foreach (CoinFixture::all() as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?nominal=7');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'main', text: 'Ни одна монета не подходит');
        self::assertSelectorNotExists(selector: 'tbody');
        self::assertCount(1, $crawler->filter('a:contains("Сбросить")'));
    }

    #[Test]
    public function aLongCollectionIsPagedAndTheTotalsCoverAllOfIt(): void
    {
        foreach (self::manyCoins(60) as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $first = $this->client->request(method: 'GET', uri: '/');

        self::assertCount(25, $first->filter('tbody tr'));
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Монеты 1–25 из 60');
        self::assertSame(['Coin 01', 'Coin 25'], [self::names($first)[0], self::names($first)[24]]);
        $footer = (string)\preg_replace('/\s+/u', '', $first->filter('tfoot')->text());
        self::assertStringContainsString('6000,00', $footer, 'the footer totals the 60 coins, not the 25 shown');

        $third = $this->client->request(method: 'GET', uri: '/?page=3');
        self::assertCount(10, $third->filter('tbody tr'));
        self::assertSame('Coin 51', self::names($third)[0]);
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Монеты 51–60 из 60');
    }

    #[Test]
    public function thePageSurvivesTheChartPeriodButNotAFilterOrASorting(): void
    {
        foreach (self::manyCoins(60) as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?page=2&sort=year&dir=desc&period=6m');

        self::assertStringContainsString('page=2', (string)$crawler->filter('nav[aria-label="Период графика"] a')->first()->attr('href'));
        self::assertStringNotContainsString('page=', (string)$crawler->filter('thead')->selectLink('Номинал')->link()->getUri());
        $hidden = $crawler->filter('form[aria-label="Фильтр монет"] input[type="hidden"]')->each(
            static fn (Crawler $input): string => (string)$input->attr('name'),
        );
        \sort($hidden);
        self::assertSame(['dir', 'period', 'sort'], $hidden, 'the filter form carries the sorting and the period, not the page');
        $next = $this->client->click($crawler->filter('nav[aria-label="Страницы"] a[rel="next"]')->link());
        self::assertStringContainsString('page=3', (string)$this->client->getRequest()->getUri());
        self::assertStringContainsString('sort=year', (string)$this->client->getRequest()->getUri());
        self::assertCount(10, $next->filter('tbody tr'));
    }

    #[Test]
    public function aPagePastTheEndGoesToTheLastOneKeepingTheFilter(): void
    {
        foreach (self::manyCoins(30) as $coin) {
            $this->repository()->save($coin);
        }

        $this->signIn();
        $this->client->request(method: 'GET', uri: '/?page=9&nominal=1');

        self::assertResponseRedirects(expectedLocation: '/?page=2&nominal=1');
    }

    #[Test]
    public function aShortCollectionHasNoPager(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');

        self::assertCount(0, $crawler->filter('nav[aria-label="Страницы"] a'));
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Монеты 1–1 из 1');
    }

    #[Test]
    public function showsTheAlloyOfACoinApartFromItsPureMetal(): void
    {
        $this->repository()->save(CoinFixture::eagle());

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');

        $row = $crawler->filter('tbody tr')->first();
        self::assertStringContainsString('Золото · 22K', $row->text());
        self::assertStringContainsString('31,10', $row->text());
        self::assertStringContainsString('вес 33,93 г · проба 91,67 %', $row->text());
    }

    #[Test]
    public function anEmptyCollectionHasNoWidgets(): void
    {
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/');

        self::assertSelectorNotExists(selector: 'section[aria-label="Сводка по коллекции"]');
    }

    #[Test]
    public function listsTheCoins(): void
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);

        foreach (CoinFixture::all() as $coin) {
            $repository->save($coin);
        }

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'main', text: '3 монеты');
        self::assertSame(['Britannia 1/2 oz Gold', 'Golden Eagle', 'Maple Leaf'], $crawler->filter('main tbody tr td:first-child div:first-child')->each(
            static fn ($node): string => $node->text(),
        ));
    }

    private function repository(): CoinRepository
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);

        return $repository;
    }

    /**
     * @return list<string> the names of the coins in the table
     */
    private static function names(Crawler $crawler): array
    {
        return $crawler->filter('tbody tr td:first-child div:first-child')->each(static fn (Crawler $node): string => $node->text());
    }

    /**
     * Coins "Coin 01" … bought at 100.00 each, all of nominal 1, issued in 2000 + n.
     *
     * @return list<Coin>
     */
    private static function manyCoins(int $count): array
    {
        $coins = [];

        for ($number = 1; $number <= $count; ++$number) {
            $coins[] = new Coin(
                id: Id::fromString(\sprintf('00000000-0000-4000-8000-%012d', $number)),
                name: \sprintf('Coin %02d', $number),
                description: '',
                purchasePrice: Money::of(amount: 10000, currency: 'EUR'),
                metal: Metal::Gold,
                weight: Weight::grams(31.1035),
                purity: Purity::percent(99.99),
                nominal: 1,
                country: Country::USA,
                year: 2000 + $number,
                purchaseDate: new \DateTimeImmutable('2024-01-01'),
                version: Version::initial(),
            );
        }

        return $coins;
    }
}

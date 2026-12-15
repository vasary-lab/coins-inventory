<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Domain\Repository\CoinRepository;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class CoinPagesTest extends RedisWebTestCase
{
    private const array SAME_ORIGIN = ['HTTP_ORIGIN' => 'http://localhost'];

    #[Test]
    public function addsACoinThroughTheForm(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/new');
        self::assertResponseIsSuccessful();

        $form = $crawler->selectButton('Добавить')->form([
            'name' => 'Maple Leaf 2021',
            'description' => 'Canadian gold',
            'metal' => 'gold',
            'country' => 'canada',
            'year' => '2021',
            'nominal' => '50',
            'weight' => '31,1035',
            'purity' => '99,99',
            'purchasePrice' => '2896,00',
            'purchaseCurrency' => 'EUR',
            'purchaseDate' => '2025-01-02',
        ]);
        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains(selector: '[role="status"]', text: 'Монета добавлена');
        self::assertSelectorTextContains(selector: 'tbody', text: 'Maple Leaf 2021');
        $coins = $this->repository()->all();
        self::assertCount(1, $coins);
        self::assertSame(289600, $coins[0]->purchasePrice->amount);
    }

    #[Test]
    public function sendingTheSameFormTwiceAddsOneCoin(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/new');
        $form = $crawler->selectButton('Добавить')->form([
            'name' => 'Maple Leaf 2021',
            'description' => 'Canadian gold',
            'metal' => 'gold',
            'country' => 'canada',
            'year' => '2021',
            'nominal' => '50',
            'weight' => '31,1035',
            'purity' => '99,99',
            'purchasePrice' => '2896,00',
            'purchaseCurrency' => 'EUR',
            'purchaseDate' => '2025-01-02',
        ]);

        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);
        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 303);
        self::assertCount(1, $this->repository()->all());
    }

    #[Test]
    public function twoFormsAreTwoCoinsEvenWhenTheyAreAlike(): void
    {
        $this->signIn();

        for ($time = 0; $time < 2; ++$time) {
            $crawler = $this->client->request(method: 'GET', uri: '/coins/new');
            $form = $crawler->selectButton('Добавить')->form([
                'name' => 'Britannia 2025', 'description' => 'Gold', 'metal' => 'gold', 'country' => 'unitedKingdom', 'year' => '2025',
                'nominal' => '100', 'weight' => '31,1035', 'purity' => '99,99', 'purchasePrice' => '2765', 'purchaseCurrency' => 'EUR',
                'purchaseDate' => '2025-01-16',
            ]);
            $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);
        }

        self::assertCount(2, $this->repository()->all());
    }

    #[Test]
    public function aFixedFormKeepsItsTokenWhenItComesBackWithErrors(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/new');
        $token = $crawler->filter('input[name="submission"]')->attr('value');
        self::assertMatchesRegularExpression('/^[0-9a-f]{32}$/', (string)$token);

        $invalid = $this->client->submit(form: $crawler->selectButton('Добавить')->form(['name' => '']), serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 422);
        self::assertSame($token, $invalid->filter('input[name="submission"]')->attr('value'));
    }

    #[Test]
    public function anInvalidFormComesBackWithTheErrorsAndWhatWasTyped(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/new');
        $form = $crawler->selectButton('Добавить')->form(['name' => '', 'weight' => 'heavy', 'purchasePrice' => '10']);

        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 422);
        self::assertSelectorExists(selector: '#coin_weight_error');
        self::assertInputValueSame(fieldName: 'weight', expectedValue: 'heavy');
        self::assertSame([], $this->repository()->all());
    }

    #[Test]
    public function aFormWithoutAValidTokenIsRefused(): void
    {
        $this->signIn();
        $this->client->request(
            method: 'POST',
            uri: '/coins/new',
            parameters: ['name' => 'X', '_csrf_token' => 'forged'],
            server: ['HTTP_ORIGIN' => 'https://evil.test'],
        );

        self::assertResponseStatusCodeSame(expectedCode: 422);
        self::assertSelectorTextContains(selector: '[role="alert"]', text: 'Форма устарела');
    }

    #[Test]
    public function editsACoinAndKeepsThePurchaseTime(): void
    {
        $this->repository()->save(CoinFixture::eagle());
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/' . CoinFixture::EAGLE . '/edit');
        self::assertInputValueSame(fieldName: 'name', expectedValue: 'Golden Eagle');
        self::assertInputValueSame(fieldName: 'purchasePrice', expectedValue: '2500.00');

        $form = $crawler->selectButton('Сохранить')->form(['name' => 'Golden Eagle 2023', 'purchasePrice' => '2450,50']);
        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 303);
        $coin = $this->repository()->get(CoinFixture::eagle()->id);
        self::assertSame('Golden Eagle 2023', $coin?->name);
        self::assertSame(245050, $coin->purchasePrice->amount);
        self::assertSame('2023-11-15T14:30:00+02:00', $coin->purchaseDate->format(\DATE_ATOM));
        self::assertSame(2, $coin->version->value);
    }

    #[Test]
    public function anEditOfAnOutdatedCoinOverwritesNothing(): void
    {
        $this->repository()->save(CoinFixture::eagle());
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/coins/' . CoinFixture::EAGLE . '/edit');
        $stale = $crawler->selectButton('Сохранить')->form(['name' => 'Mine']);
        $this->client->submit(form: $crawler->selectButton('Сохранить')->form(['name' => 'Theirs']), serverParameters: self::SAME_ORIGIN);

        $this->client->submit(form: $stale, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 409);
        self::assertSelectorTextContains(selector: '[role="alert"]', text: 'монету изменили');
        self::assertSame('Theirs', $this->repository()->get(CoinFixture::eagle()->id)?->name);
    }

    #[Test]
    public function anUnknownCoinHasNoEditPage(): void
    {
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/coins/9b4e1170-b626-4854-a003-1fb5d6f51309/edit');

        self::assertResponseStatusCodeSame(expectedCode: 404);
    }

    #[Test]
    public function deletesACoinFromTheList(): void
    {
        $this->repository()->save(CoinFixture::eagle());
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');
        $form = $crawler->filter('form[action="/coins/' . CoinFixture::EAGLE . '/delete"]')->form();

        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);

        self::assertResponseStatusCodeSame(expectedCode: 303);
        $this->client->followRedirect();
        self::assertSelectorTextContains(selector: '[role="status"]', text: 'Монета удалена');
        self::assertSame([], $this->repository()->all());
    }

    #[Test]
    public function aCoinChangedSinceTheListWasShownIsNotDeleted(): void
    {
        $this->repository()->save(CoinFixture::eagle());
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');
        $form = $crawler->filter('form[action="/coins/' . CoinFixture::EAGLE . '/delete"]')->form();
        $loaded = $this->repository()->get(CoinFixture::eagle()->id);
        self::assertNotNull($loaded);
        $this->repository()->save($loaded);

        $this->client->submit(form: $form, serverParameters: self::SAME_ORIGIN);
        $this->client->followRedirect();

        self::assertSelectorTextContains(selector: '[role="status"]', text: 'Монету изменили');
        self::assertCount(1, $this->repository()->all());
    }

    private function repository(): CoinRepository
    {
        $repository = self::getContainer()->get(CoinRepository::class);
        self::assertInstanceOf(CoinRepository::class, $repository);

        return $repository;
    }
}

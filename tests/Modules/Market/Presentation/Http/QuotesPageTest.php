<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Presentation\Http;

use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\DomCrawler\Crawler;

final class QuotesPageTest extends RedisWebTestCase
{
    #[Test]
    public function anEmptyHistorySaysSo(): void
    {
        $this->signIn();
        $this->client->request(method: 'GET', uri: '/quotes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'h1', text: 'История котировок');
        self::assertSelectorTextContains(selector: 'main', text: 'Запросов к провайдерам пока не было');
        self::assertSelectorNotExists(selector: 'table');
    }

    #[Test]
    public function listsEveryRequestNewestFirstWithItsProviderAndOutcome(): void
    {
        $history = $this->history();
        $history->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 98.7654));
        $history->record(self::failed(at: '2026-12-15T11:00:00+00:00', provider: 'backup', reason: 'cURL error 6: could not resolve host'));
        $history->record(self::answered(at: '2026-12-15T12:00:00+00:00', price: 99.5, metal: Metal::Silver, currency: 'USD', provider: 'backup'));
        $this->signIn();

        $crawler = $this->client->request(method: 'GET', uri: '/quotes');

        self::assertResponseIsSuccessful();
        $rows = $crawler->filter('tbody tr');
        self::assertCount(3, $rows);
        $first = $rows->eq(0)->text();
        self::assertStringContainsString('Серебро', $first);
        self::assertStringContainsString('USD', $first);
        self::assertStringContainsString('BACKUP', $first);
        self::assertStringContainsString('99,5000', $first);
        self::assertStringContainsString('Ответил', $first);
        $second = $rows->eq(1)->text();
        self::assertStringContainsString('Ошибка', $second);
        self::assertStringContainsString('could not resolve host', $second);
        self::assertStringContainsString('—', $second);
        $third = $rows->eq(2)->text();
        self::assertStringContainsString('XAUS', $third);
        self::assertStringContainsString('98,7654', $third);
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Запросы 1–3 из 3');
        self::assertSelectorNotExists(selector: 'nav[aria-label="Страницы"] a');
    }

    #[Test]
    public function pagesThroughTheHistory(): void
    {
        for ($minute = 0; $minute < 60; ++$minute) {
            $this->history()->record(self::answered(at: \sprintf('2026-12-15T10:%02d:00+00:00', $minute), price: 100.0 + $minute));
        }

        $this->signIn();
        $first = $this->client->request(method: 'GET', uri: '/quotes');
        self::assertCount(25, $first->filter('tbody tr'));
        self::assertStringContainsString('159,0000', $first->filter('tbody tr')->first()->text());
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Запросы 1–25 из 60');
        self::assertSame('1', \trim($first->filter('nav[aria-label="Страницы"] [aria-current="page"]')->text()));
        self::assertCount(0, $first->filter('a[rel="prev"]'));

        $second = $this->client->click($first->filter('a[rel="next"]')->link());
        self::assertCount(25, $second->filter('tbody tr'));
        self::assertStringContainsString('134,0000', $second->filter('tbody tr')->first()->text());
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Запросы 26–50 из 60');

        $third = $this->client->request(method: 'GET', uri: '/quotes?page=3');
        self::assertCount(10, $third->filter('tbody tr'));
        self::assertSelectorTextContains(selector: 'nav[aria-label="Страницы"]', text: 'Запросы 51–60 из 60');
        self::assertCount(0, $third->filter('a[rel="next"]'));
        self::assertCount(1, $third->filter('a[rel="prev"]'));
    }

    #[Test]
    public function aPagePastTheEndGoesToTheLastOne(): void
    {
        for ($minute = 0; $minute < 30; ++$minute) {
            $this->history()->record(self::answered(at: \sprintf('2026-12-15T10:%02d:00+00:00', $minute), price: 100.0));
        }

        $this->signIn();
        $this->client->request(method: 'GET', uri: '/quotes?page=99');

        self::assertResponseRedirects(expectedLocation: '/quotes?page=2');
    }

    #[Test]
    public function aPageBelowOneIsThePageOne(): void
    {
        $this->history()->record(self::answered(at: '2026-12-15T10:00:00+00:00', price: 100.0));
        $this->signIn();

        $crawler = $this->client->request(method: 'GET', uri: '/quotes?page=-5');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('tbody tr'));
    }

    #[Test]
    public function isInTheMenuAndNeedsASignIn(): void
    {
        $this->client->request(method: 'GET', uri: '/quotes');
        self::assertResponseRedirects(expectedLocation: '/login');

        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/quotes');

        self::assertSame(['Монеты', 'Котировки'], $this->menu($crawler));
        self::assertSame('Котировки', \trim($crawler->filter('nav a[aria-current="page"]')->text()));
    }

    /**
     * @return list<string>
     */
    private function menu(Crawler $crawler): array
    {
        return \array_map('trim', $crawler->filter('header nav > div > a:not([lang])')->each(static fn (Crawler $node): string => $node->text()));
    }

    private function history(): QuoteHistory
    {
        $history = self::getContainer()->get(QuoteHistory::class);
        self::assertInstanceOf(QuoteHistory::class, $history);

        return $history;
    }

    private static function answered(
        string $at,
        float $price,
        Metal $metal = Metal::Gold,
        string $currency = 'EUR',
        string $provider = 'xaus',
    ): Quote {
        return Quote::answered(
            id: new UuidV7IdGenerator()->generate(),
            requestedAt: new \DateTimeImmutable($at),
            price: new SpotPrice(pricePerGram: $price, currency: $currency),
            metal: $metal,
            provider: $provider,
            durationMs: 120,
        );
    }

    private static function failed(string $at, string $provider, string $reason): Quote
    {
        return Quote::failed(
            id: new UuidV7IdGenerator()->generate(),
            requestedAt: new \DateTimeImmutable($at),
            metal: Metal::Gold,
            currency: 'EUR',
            provider: $provider,
            failure: $reason,
            durationMs: 10000,
        );
    }
}

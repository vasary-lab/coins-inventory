<?php

declare(strict_types=1);

namespace App\Tests\Presentation\Layout;

use App\Presentation\Layout\Locales;
use App\Tests\Modules\Inventory\Fixture\CoinFixture;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\BrowserKit\Cookie;

final class SwitchLocaleTest extends RedisWebTestCase
{
    #[Test]
    public function remembersTheLanguageForAYearAndGoesBackToThePage(): void
    {
        $this->client->request(method: 'GET', uri: '/locale/en?next=%2F%3Fsort%3Dyear');

        self::assertResponseRedirects(expectedLocation: '/?sort=year');
        $cookie = $this->client->getResponse()->headers->getCookies()[0];
        self::assertSame(Locales::COOKIE, $cookie->getName());
        self::assertSame('en', $cookie->getValue());
        self::assertGreaterThan(\time() + 300 * 86400, $cookie->getExpiresTime());
        self::assertSame('lax', \strtolower((string)$cookie->getSameSite()));
        self::assertTrue($cookie->isHttpOnly());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function foreignTargets(): iterable
    {
        yield 'another site' => ['https://evil.test/'];
        yield 'protocol-relative' => ['//evil.test/'];
        yield 'with a backslash' => ['/\\evil.test'];
        yield 'not a path' => ['evil'];
        yield 'empty' => [''];
    }

    #[Test]
    #[DataProvider('foreignTargets')]
    public function onlyAPathOfThisSiteIsAnAcceptableWayBack(string $next): void
    {
        $this->client->request(method: 'GET', uri: '/locale/en', parameters: ['next' => $next]);

        self::assertResponseRedirects(expectedLocation: '/');
    }

    #[Test]
    public function aLanguageWeDoNotHaveIsNotFound(): void
    {
        $this->client->request(method: 'GET', uri: '/locale/de');

        self::assertResponseStatusCodeSame(expectedCode: 404);
        self::assertNull($this->client->getCookieJar()->get(Locales::COOKIE));
    }

    #[Test]
    public function aVisitorNotSignedInCanSwitchToo(): void
    {
        $this->client->request(method: 'GET', uri: '/locale/en');

        self::assertResponseRedirects(expectedLocation: '/');
    }

    #[Test]
    public function thePageSpeaksTheChosenLanguage(): void
    {
        $this->client->request(method: 'GET', uri: '/login/callback?state=x');
        self::assertSelectorTextContains(selector: 'h1', text: 'Вход не удался');

        $this->client->getCookieJar()->set(new Cookie(name: Locales::COOKIE, value: 'en'));
        $this->client->request(method: 'GET', uri: '/login/callback?state=x');

        self::assertSelectorTextContains(selector: 'h1', text: 'Sign-in failed');
        self::assertSelectorExists(selector: 'html[lang="en"]');
    }

    #[Test]
    public function aSignedInPageIsTranslatedAndFormattedForTheLanguage(): void
    {
        $repository = self::getContainer()->get(\App\Modules\Inventory\Domain\Repository\CoinRepository::class);
        self::assertInstanceOf(\App\Modules\Inventory\Domain\Repository\CoinRepository::class, $repository);
        $repository->save(CoinFixture::eagle());
        $this->signIn();
        $this->client->getCookieJar()->set(new Cookie(name: Locales::COOKIE, value: 'en'));

        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'h1', text: 'Coins');
        self::assertSelectorTextContains(selector: 'thead', text: 'Country');
        self::assertSelectorTextContains(selector: 'tbody', text: 'USA');
        self::assertSelectorTextContains(selector: 'tbody', text: '€2,500.00');
    }

    #[Test]
    public function theApiAnswersInEnglishWhateverTheCookieSays(): void
    {
        $this->client->getCookieJar()->set(new Cookie(name: Locales::COOKIE, value: 'ru'));

        $this->client->jsonRequest(method: 'POST', uri: '/api/inventory', parameters: ['name' => '']);

        self::assertResponseStatusCodeSame(expectedCode: 422);
        $violations = $this->json()['violations'] ?? null;
        self::assertIsArray($violations);
        $messages = \json_encode($violations, \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR);
        self::assertStringContainsString('This value should not be blank', $messages);
        self::assertStringNotContainsString('Значение', $messages);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function paths(): iterable
    {
        yield 'the API' => ['/api/inventory', true];
        yield 'a path of the API' => ['/api/inventory/0193ce8c-5e87-7f73-81de-b17ef561d33c', true];
        yield 'the MCP endpoint' => ['/_mcp', true];
        yield 'a page' => ['/', false];
        yield 'a page whose name starts like the API' => ['/apiary', false];
        yield 'the quotes page' => ['/quotes', false];
    }

    #[Test]
    #[DataProvider('paths')]
    public function onlyTheMachineInterfacesAreInEnglish(string $path, bool $machine): void
    {
        self::assertSame($machine, Locales::isMachineInterface($path));
    }

    #[Test]
    public function aCookieNamingAnUnknownLanguageIsIgnored(): void
    {
        $this->client->getCookieJar()->set(new Cookie(name: Locales::COOKIE, value: 'de'));

        $this->client->request(method: 'GET', uri: '/login/callback?state=x');

        self::assertSelectorTextContains(selector: 'h1', text: 'Вход не удался');
    }

    #[Test]
    public function theHeaderOffersBothLanguagesAndMarksTheCurrentOne(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/?sort=year');

        $links = $crawler->filter('[role="group"][aria-label="Язык"] a');
        self::assertCount(2, $links);
        self::assertSame(['RU', 'EN'], \array_map('trim', $links->each(static fn ($node): string => $node->text())));
        self::assertSame('RU', \trim($crawler->filter('[role="group"][aria-label="Язык"] a[aria-current="true"]')->text()));
        \parse_str((string)\parse_url((string)$links->eq(1)->attr('href'), \PHP_URL_QUERY), $query);
        self::assertSame('/?sort=year', $query['next'] ?? null);
        self::assertSame('/locale/en', \parse_url((string)$links->eq(1)->attr('href'), \PHP_URL_PATH));
    }
}

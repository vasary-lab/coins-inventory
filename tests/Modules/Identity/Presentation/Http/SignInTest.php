<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Presentation\Http;

use App\Tests\Modules\Identity\Fixture\FakeAuthentik;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

final class SignInTest extends RedisWebTestCase
{
    #[Test]
    public function aVisitorIsSentToAuthentikAndBackToThePageAskedFor(): void
    {
        $this->client->request(method: 'GET', uri: '/?sort=name');
        self::assertResponseRedirects(expectedLocation: '/login');

        $state = $this->startSignIn();
        $this->client->request(method: 'GET', uri: '/login/callback', parameters: ['code' => FakeAuthentik::GOOD_CODE, 'state' => $state]);

        self::assertResponseRedirects(expectedLocation: 'http://localhost/?sort=name');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains(selector: 'nav', text: 'Viktor');
    }

    #[Test]
    public function anAnswerWithAnotherStateIsRefused(): void
    {
        $this->startSignIn();
        $this->client->request(method: 'GET', uri: '/login/callback', parameters: ['code' => FakeAuthentik::GOOD_CODE, 'state' => 'forged']);

        self::assertResponseStatusCodeSame(expectedCode: 401);
        self::assertSelectorTextContains(selector: 'h1', text: 'Вход не удался');
        $this->client->request(method: 'GET', uri: '/');
        self::assertResponseRedirects(expectedLocation: '/login');
    }

    #[Test]
    public function aStateCannotBeUsedTwice(): void
    {
        $state = $this->startSignIn();
        $this->client->request(method: 'GET', uri: '/login/callback', parameters: ['code' => 'stolen-code', 'state' => $state]);
        $this->client->request(method: 'GET', uri: '/login/callback', parameters: ['code' => FakeAuthentik::GOOD_CODE, 'state' => $state]);

        self::assertResponseStatusCodeSame(expectedCode: 401);
    }

    #[Test]
    public function someoneOutsideTheGroupIsShownTheDoor(): void
    {
        $authentik = self::getContainer()->get(FakeAuthentik::class);
        self::assertInstanceOf(FakeAuthentik::class, $authentik);
        $authentik->groups = ['staff'];

        $state = $this->startSignIn();
        $this->client->request(method: 'GET', uri: '/login/callback', parameters: ['code' => FakeAuthentik::GOOD_CODE, 'state' => $state]);

        self::assertResponseStatusCodeSame(expectedCode: 403);
        self::assertSelectorTextContains(selector: 'h1', text: 'Нет доступа');
    }

    #[Test]
    public function anUnreachableAuthentikIsReported(): void
    {
        $authentik = self::getContainer()->get(FakeAuthentik::class);
        self::assertInstanceOf(FakeAuthentik::class, $authentik);
        $authentik->down = true;

        $this->client->request(method: 'GET', uri: '/login');

        self::assertResponseStatusCodeSame(expectedCode: 502);
        self::assertSelectorTextContains(selector: 'h1', text: 'Вход не удался');
    }

    #[Test]
    public function signingOutEndsTheSession(): void
    {
        $this->signIn();
        $crawler = $this->client->request(method: 'GET', uri: '/');
        $form = $crawler->filter('form[action="/logout"]')->form();

        $this->client->submit(form: $form, serverParameters: ['HTTP_ORIGIN' => 'http://localhost']);

        self::assertResponseRedirects(expectedLocation: '/login');
        $this->client->request(method: 'GET', uri: '/');
        self::assertResponseRedirects(expectedLocation: '/login');
    }

    /**
     * @return string the state sent to Authentik
     */
    private function startSignIn(): string
    {
        $this->client->request(method: 'GET', uri: '/login');
        $location = (string)$this->client->getResponse()->headers->get('Location');
        self::assertStringStartsWith('https://auth.test/application/o/authorize/?', $location);
        \parse_str((string)\parse_url($location, \PHP_URL_QUERY), $query);
        self::assertSame('http://localhost/login/callback', $query['redirect_uri'] ?? null);
        self::assertIsString($query['state'] ?? null);

        return $query['state'];
    }
}

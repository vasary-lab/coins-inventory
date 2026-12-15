<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Infrastructure\Oidc;

use App\Modules\Identity\Application\SignInAttempt;
use App\Modules\Identity\Application\SignInFailed;
use App\Modules\Identity\Infrastructure\Oidc\OidcProvider;
use App\Tests\Modules\Identity\Fixture\FakeAuthentik;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OidcProviderTest extends TestCase
{
    private FakeAuthentik $authentik;

    #[Test]
    public function buildsTheAuthorizationUrlFromDiscovery(): void
    {
        $attempt = self::signInAttempt();

        $url = $this->provider()->authorizationUrl($attempt);

        self::assertStringStartsWith('https://auth.test/application/o/authorize/?', $url);
        \parse_str((string)\parse_url($url, \PHP_URL_QUERY), $query);
        self::assertSame(
            [
                'response_type' => 'code',
                'client_id' => 'coins-test',
                'redirect_uri' => 'https://coins.test/login/callback',
                'scope' => 'openid email profile',
                'state' => 'the-state',
                'code_challenge' => $attempt->codeChallenge(),
                'code_challenge_method' => 'S256',
            ],
            $query,
        );
    }

    #[Test]
    public function exchangesTheCodeForTheMember(): void
    {
        $member = $this->provider()->member(attempt: self::signInAttempt(), code: FakeAuthentik::GOOD_CODE);

        self::assertSame('a1b2c3', $member->subject);
        self::assertSame('viktor@example.test', $member->email);
        self::assertSame('Viktor', $member->name);
        self::assertSame(['coins-inventory'], $member->groups);
        self::assertSame('the-verifier', $this->authentik->tokenRequest['code_verifier'] ?? null);
        self::assertSame('test-only-not-a-secret', $this->authentik->tokenRequest['client_secret'] ?? null);
        self::assertSame('https://coins.test/login/callback', $this->authentik->tokenRequest['redirect_uri'] ?? null);
    }

    #[Test]
    public function aRefusedCodeFailsTheSignIn(): void
    {
        $this->expectException(SignInFailed::class);

        $this->provider()->member(attempt: self::signInAttempt(), code: 'stolen-code');
    }

    #[Test]
    public function anUnreachableProviderFailsTheSignIn(): void
    {
        $this->authentik->down = true;

        $this->expectException(SignInFailed::class);

        $this->provider()->authorizationUrl(self::signInAttempt());
    }

    #[Test]
    public function aProviderThatIsNotTheConfiguredIssuerIsRefused(): void
    {
        $impostor = new OidcProvider(
            http: new MockHttpClient(new MockResponse(
                body: '{"issuer": "https://evil.test/", "authorization_endpoint": "https://evil.test/authorize"}',
            )),
            cache: new ArrayAdapter,
            issuer: FakeAuthentik::ISSUER,
            clientId: 'coins-test',
            clientSecret: 'secret',
        );

        $this->expectException(SignInFailed::class);

        $impostor->authorizationUrl(self::signInAttempt());
    }

    protected function setUp(): void
    {
        $this->authentik = new FakeAuthentik;
    }

    private static function signInAttempt(): SignInAttempt
    {
        return SignInAttempt::resume(state: 'the-state', codeVerifier: 'the-verifier', redirectUri: 'https://coins.test/login/callback');
    }

    private function provider(): OidcProvider
    {
        return new OidcProvider(
            http: new MockHttpClient($this->authentik),
            cache: new ArrayAdapter,
            issuer: FakeAuthentik::ISSUER,
            clientId: 'coins-test',
            clientSecret: 'test-only-not-a-secret',
        );
    }
}

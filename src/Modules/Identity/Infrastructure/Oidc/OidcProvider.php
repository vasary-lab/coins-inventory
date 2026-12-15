<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Oidc;

use App\Modules\Identity\Application\Port\IdentityProvider;
use App\Modules\Identity\Application\SignInAttempt;
use App\Modules\Identity\Application\SignInFailed;
use App\Modules\Identity\Domain\Member;
use Psr\Cache\InvalidArgumentException as CacheFailure;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpFailure;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Authorization code flow with PKCE against any OpenID Connect provider (Authentik here), found through discovery.
 *
 * The code is exchanged at the token endpoint over TLS with the client secret, and who signed in is read from the
 * userinfo endpoint with the access token it returned. Both answers come straight from the provider over TLS, which
 * OpenID Connect Core 3.1.3.7 accepts in place of checking the ID token's signature; the ID token is not used.
 * Group membership comes from the "groups" claim, which Authentik's "profile" scope includes.
 */
final readonly class OidcProvider implements IdentityProvider
{
    private const string SCOPES = 'openid email profile';

    private const int DISCOVERY_TTL = 3600;

    public function __construct(
        private HttpClientInterface $http,
        private CacheInterface $cache,
        private string $issuer,
        private string $clientId,
        private string $clientSecret,
    ) {
    }

    /**
     * @throws SignInFailed
     */
    public function authorizationUrl(SignInAttempt $attempt): string
    {
        return $this->endpoint('authorization_endpoint') . '?' . \http_build_query([
            'response_type' => 'code',
            'client_id' => $this->clientId,
            'redirect_uri' => $attempt->redirectUri,
            'scope' => self::SCOPES,
            'state' => $attempt->state,
            'code_challenge' => $attempt->codeChallenge(),
            'code_challenge_method' => 'S256',
        ]);
    }

    /**
     * @throws \InvalidArgumentException
     * @throws SignInFailed
     */
    public function member(SignInAttempt $attempt, string $code): Member
    {
        $tokens = $this->json(method: 'POST', url: $this->endpoint('token_endpoint'), options: [
            'body' => [
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => $attempt->redirectUri,
                'code_verifier' => $attempt->codeVerifier,
                'client_id' => $this->clientId,
                'client_secret' => $this->clientSecret,
            ],
        ]);
        $accessToken = $tokens['access_token'] ?? null;

        if (!\is_string($accessToken) || '' === $accessToken) {
            throw new SignInFailed('The provider answered the code without an access token');
        }

        $claims = $this->json(method: 'GET', url: $this->endpoint('userinfo_endpoint'), options: ['auth_bearer' => $accessToken]);
        $subject = $claims['sub'] ?? null;
        $email = $claims['email'] ?? null;
        $name = $claims['name'] ?? $claims['preferred_username'] ?? $email;
        $groups = $claims['groups'] ?? [];

        if (!\is_string($subject) || '' === $subject) {
            throw new SignInFailed('The provider did not say who signed in (no "sub" claim)');
        }

        return new Member(
            subject: $subject,
            email: \is_string($email) ? $email : '',
            name: \is_string($name) ? $name : $subject,
            groups: \is_array($groups) ? \array_values(\array_filter($groups, \is_string(...))) : [],
        );
    }

    /**
     * @throws SignInFailed
     */
    private function endpoint(string $name): string
    {
        try {
            $configuration = $this->cache->get(
                key: 'identity.oidc.' . \hash(algo: 'xxh128', data: $this->issuer),
                callback: function (ItemInterface $item): array {
                    $item->expiresAfter(self::DISCOVERY_TTL);

                    return $this->json(method: 'GET', url: \rtrim($this->issuer, '/') . '/.well-known/openid-configuration');
                },
            );
        } catch (CacheFailure $exception) {
            throw new SignInFailed(message: 'The provider configuration cannot be cached', previous: $exception);
        }

        $issuer = $configuration['issuer'] ?? null;

        if (!\is_string($issuer) || \rtrim($issuer, '/') !== \rtrim($this->issuer, '/')) {
            throw new SignInFailed(\sprintf('The provider calls itself "%s", not "%s"', \is_string($issuer) ? $issuer : '?', $this->issuer));
        }

        $endpoint = $configuration[$name] ?? null;

        if (!\is_string($endpoint) || !\str_starts_with($endpoint, 'https://')) {
            throw new SignInFailed(\sprintf('The provider configuration has no HTTPS "%s"', $name));
        }

        return $endpoint;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<mixed>
     * @throws SignInFailed
     */
    private function json(string $method, string $url, array $options = []): array
    {
        try {
            return $this->http->request(method: $method, url: $url, options: $options + ['timeout' => 10])->toArray();
        } catch (HttpFailure $exception) {
            throw new SignInFailed(message: \sprintf('%s %s failed: %s', $method, $url, $exception->getMessage()), previous: $exception);
        }
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Fixture;

use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Contracts\HttpClient\ResponseInterface;

/**
 * Stands in for Authentik behind the identity HTTP client: discovery, the token endpoint and userinfo.
 * It accepts the code "good-code" only when the PKCE verifier matches the challenge of the last authorization URL.
 */
final class FakeAuthentik
{
    public const string ISSUER = 'https://auth.test/application/o/coins-inventory/';

    public const string GOOD_CODE = 'good-code';

    /**
     * @var list<string> groups the next signed-in person belongs to
     */
    public array $groups = ['coins-inventory'];

    public bool $down = false;

    /**
     * @var array<string, string> the last token request
     */
    public array $tokenRequest = [];

    /**
     * @param array<string, mixed> $options
     * @throws \JsonException
     */
    public function __invoke(string $method, string $url, array $options): ResponseInterface
    {
        if ($this->down) {
            return new MockResponse(body: '', info: ['http_code' => 503]);
        }

        return match (\strtok($url, '?')) {
            self::ISSUER . '.well-known/openid-configuration' => self::json([
                'issuer' => self::ISSUER,
                'authorization_endpoint' => 'https://auth.test/application/o/authorize/',
                'token_endpoint' => 'https://auth.test/application/o/token/',
                'userinfo_endpoint' => 'https://auth.test/application/o/userinfo/',
            ]),
            'https://auth.test/application/o/token/' => $this->token($options),
            'https://auth.test/application/o/userinfo/' => self::json([
                'sub' => 'a1b2c3',
                'email' => 'viktor@example.test',
                'name' => 'Viktor',
                'groups' => $this->groups,
            ]),
            default => new MockResponse(body: '', info: ['http_code' => 404]),
        };
    }

    /**
     * @param array<string, mixed> $options
     * @throws \JsonException
     */
    private function token(array $options): MockResponse
    {
        $body = $options['body'] ?? '';
        \parse_str(\is_string($body) ? $body : '', $form);
        $this->tokenRequest = [];

        foreach ($form as $key => $value) {
            if (!\is_string($value)) {
                continue;
            }

            $this->tokenRequest[(string)$key] = $value;
        }

        return self::GOOD_CODE === ($form['code'] ?? null)
            ? self::json(['access_token' => 'access-token', 'token_type' => 'Bearer'])
            : new MockResponse(body: '{"error": "invalid_grant"}', info: ['http_code' => 400]);
    }

    /**
     * @param array<string, mixed> $data
     * @throws \JsonException
     */
    private static function json(array $data): MockResponse
    {
        return new MockResponse(
            body: \json_encode($data, \JSON_THROW_ON_ERROR),
            info: ['http_code' => 200, 'response_headers' => ['Content-Type' => 'application/json']],
        );
    }
}

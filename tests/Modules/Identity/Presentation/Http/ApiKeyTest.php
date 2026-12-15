<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Presentation\Http;

use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ApiKeyTest extends RedisWebTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function protectedEndpoints(): iterable
    {
        yield 'coins' => ['GET', '/api/inventory'];
        yield 'profitability' => ['GET', '/api/inventory/profitability'];
        yield 'placing' => ['POST', '/api/inventory'];
        yield 'MCP' => ['POST', '/_mcp'];
    }

    /**
     * @return iterable<string, array{string|null}>
     */
    public static function wrongKeys(): iterable
    {
        yield 'none' => [null];
        yield 'another key' => ['Bearer not-the-key'];
        yield 'the key without the scheme' => [self::API_KEY];
    }

    #[Test]
    #[DataProvider('protectedEndpoints')]
    public function theApiAndMcpNeedTheKey(string $method, string $uri): void
    {
        $this->client->request(method: $method, uri: $uri, server: ['HTTP_AUTHORIZATION' => '']);

        self::assertResponseStatusCodeSame(expectedCode: 401);
        self::assertResponseHeaderSame(headerName: 'WWW-Authenticate', expectedValue: 'Bearer');
    }

    #[Test]
    #[DataProvider('wrongKeys')]
    public function onlyTheRightKeyOpensTheApi(?string $authorization): void
    {
        $this->client->request(method: 'GET', uri: '/api/inventory', server: ['HTTP_AUTHORIZATION' => (string)$authorization]);

        self::assertResponseStatusCodeSame(expectedCode: 401);
    }

    #[Test]
    public function theKeyOpensTheApi(): void
    {
        $this->client->request(method: 'GET', uri: '/api/inventory');

        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function theKeyDoesNotOpenThePages(): void
    {
        $this->client->request(method: 'GET', uri: '/');

        self::assertResponseRedirects(expectedLocation: '/login');
    }

    #[Test]
    public function theHealthProbeStaysOpen(): void
    {
        $this->client->request(method: 'GET', uri: '/api/maintenance/health', server: ['HTTP_AUTHORIZATION' => '']);

        self::assertResponseIsSuccessful();
    }
}

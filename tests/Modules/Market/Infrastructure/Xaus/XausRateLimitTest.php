<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Infrastructure\Xaus;

use App\Modules\Market\Infrastructure\Xaus\XausClient;
use App\Modules\Market\Infrastructure\Xaus\XausRateLimit;
use App\Modules\Market\Infrastructure\Xaus\XausUnavailable;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Kevinrob\GuzzleCache\CacheMiddleware;
use Kevinrob\GuzzleCache\Storage\Psr6CacheStorage;
use Kevinrob\GuzzleCache\Strategy\GreedyCacheStrategy;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

final class XausRateLimitTest extends TestCase
{
    private const string GOLD = '{"xau": {"price": 98.76}}';

    #[Test]
    public function aRequestIsSentWhileTheBucketHasTokensAndRefusedWhenItIsEmpty(): void
    {
        $handler = new MockHandler([
            new Response(status: 200, body: self::GOLD),
            new Response(status: 200, body: self::GOLD),
            new Response(status: 200, body: self::GOLD),
        ]);
        $xaus = $this->xaus(handler: $handler, tokens: 2);

        $xaus->get(uri: 'spot', query: ['currency' => 'EUR']);
        $xaus->get(uri: 'spot', query: ['currency' => 'USD']);

        try {
            $xaus->get(uri: 'spot', query: ['currency' => 'CHF']);
            self::fail('The third request was sent');
        } catch (XausUnavailable $exception) {
            self::assertStringContainsString('request limit for xaus.com is reached', $exception->getMessage());
            self::assertSame(1, $handler->count(), 'the refused request never reached the network');
        }
    }

    #[Test]
    public function anAnswerFromTheCacheCostsNoToken(): void
    {
        $handler = new MockHandler([new Response(status: 200, body: self::GOLD), new Response(status: 200, body: self::GOLD)]);
        $xaus = $this->xaus(handler: $handler, tokens: 1, cached: true);

        $first = $xaus->get(uri: 'spot', query: ['currency' => 'EUR']);
        $second = $xaus->get(uri: 'spot', query: ['currency' => 'EUR']);
        $third = $xaus->get(uri: 'spot', query: ['currency' => 'EUR']);

        self::assertTrue($first->fresh);
        self::assertFalse($second->fresh);
        self::assertFalse($third->fresh);
        self::assertSame(1, $handler->count(), 'one request left, so only the first went out');
    }

    private function xaus(MockHandler $handler, int $tokens, bool $cached = false): XausClient
    {
        $limiter = new RateLimiterFactory(
            config: ['id' => 'xaus', 'policy' => 'token_bucket', 'limit' => $tokens, 'rate' => ['interval' => '1 hour', 'amount' => 1]],
            storage: new InMemoryStorage,
        );
        $stack = HandlerStack::create($handler);

        if ($cached) {
            $stack->push(new CacheMiddleware(new GreedyCacheStrategy(cache: new Psr6CacheStorage(new ArrayAdapter), defaultTtl: 3600)));
        }

        // Pushed after the cache: closer to the network, as in the service definition.
        $stack->push(new XausRateLimit($limiter));

        return new XausClient(new Client(['base_uri' => 'https://xaus.test/api/v1/', 'handler' => $stack]));
    }
}

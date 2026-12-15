<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Infrastructure\Xaus;

use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Modules\Market\Infrastructure\Xaus\XausClient;
use App\Modules\Market\Infrastructure\Xaus\XausSpotPriceProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class XausSpotPriceProviderTest extends TestCase
{
    private const string SPOT = '{"xau": {"price": 98.76, "currency": "EUR", "unit": "gram"}, "silver_usd_oz": 43.2, "fx_rate": 0.93}';

    private const string PLATINUM = '{"symbol": "platinum", "points": [{"t": 1, "c": 1200.0}, {"t": 2, "c": 1296.3}]}';

    #[Test]
    public function readsTheGramPriceOfGold(): void
    {
        $handler = new MockHandler([new Response(status: 200, body: self::SPOT)]);

        $provided = self::provider($handler)->spotPrice(metal: Metal::Gold, currency: 'EUR');

        self::assertSame(98.76, $provided->price->pricePerGram);
        self::assertSame('EUR', $provided->price->currency);
        self::assertTrue($provided->fresh);
        self::assertSame('currency=EUR&unit=gram', $handler->getLastRequest()?->getUri()->getQuery());
        self::assertSame('/api/v1/spot', $handler->getLastRequest()->getUri()->getPath());
    }

    #[Test]
    public function isCalledXaus(): void
    {
        self::assertSame('xaus', self::provider(new MockHandler([]))->name());
    }

    #[Test]
    public function convertsSilverFromDollarsPerOunceToTheAskedCurrencyPerGram(): void
    {
        $price = self::provider(new MockHandler([new Response(status: 200, body: self::SPOT)]))->spotPrice(metal: Metal::Silver, currency: 'EUR')->price;

        self::assertEqualsWithDelta(43.2 / 31.1034768 * 0.93, $price->pricePerGram, 0.0000001);
        self::assertSame('EUR', $price->currency);
    }

    #[Test]
    public function convertsPlatinumFromTheLastDailyCandle(): void
    {
        $handler = new MockHandler([new Response(status: 200, body: self::SPOT), new Response(status: 200, body: self::PLATINUM)]);

        $price = self::provider($handler)->spotPrice(metal: Metal::Platinum, currency: 'EUR')->price;

        self::assertEqualsWithDelta(1296.3 / 31.1034768 * 0.93, $price->pricePerGram, 0.0000001);
        self::assertSame('/api/v1/chart', $handler->getLastRequest()?->getUri()->getPath());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function cachedAnswers(): iterable
    {
        yield 'hit' => ['HIT'];
        yield 'stale' => ['STALE'];
    }

    #[Test]
    #[DataProvider('cachedAnswers')]
    public function anAnswerFromTheCacheIsNotFresh(string $cache): void
    {
        $answer = new Response(status: 200, headers: ['X-Kevinrob-Cache' => $cache], body: self::SPOT);

        self::assertFalse(self::provider(new MockHandler([$answer]))->spotPrice(metal: Metal::Gold, currency: 'EUR')->fresh);
    }

    #[Test]
    public function anAnswerThroughTheCacheThatMissedIsFresh(): void
    {
        $answer = new Response(status: 200, headers: ['X-Kevinrob-Cache' => 'MISS'], body: self::SPOT);

        self::assertTrue(self::provider(new MockHandler([$answer]))->spotPrice(metal: Metal::Gold, currency: 'EUR')->fresh);
    }

    #[Test]
    public function platinumIsFreshWhenEitherRequestReachedXaus(): void
    {
        $cached = ['X-Kevinrob-Cache' => 'HIT'];
        $handler = new MockHandler([new Response(status: 200, headers: $cached, body: self::SPOT), new Response(status: 200, body: self::PLATINUM)]);

        self::assertTrue(self::provider($handler)->spotPrice(metal: Metal::Platinum, currency: 'EUR')->fresh);
    }

    /**
     * @return iterable<string, array{Response|ConnectException, string}>
     */
    public static function failures(): iterable
    {
        yield 'unreachable' => [new ConnectException(message: 'timeout', request: new Request(method: 'GET', uri: 'spot')), 'timeout'];
        yield 'server error' => [new Response(status: 500), '500 Internal Server Error'];
        yield 'not JSON' => [new Response(status: 200, body: '<html>'), 'unreadable JSON'];
        yield 'no gold price' => [new Response(status: 200, body: '{"silver_usd_oz": 1}'), 'without a gold price'];
        yield 'price is text' => [new Response(status: 200, body: '{"xau": {"price": "98.76"}}'), 'without a gold price'];
        yield 'negative price' => [new Response(status: 200, body: '{"xau": {"price": -1}}'), 'cannot be negative'];
    }

    #[Test]
    #[DataProvider('failures')]
    public function anyFailureMeansThePriceIsUnavailable(Response|ConnectException $answer, string $reason): void
    {
        try {
            self::provider(new MockHandler([$answer]))->spotPrice(metal: Metal::Gold, currency: 'EUR');
            self::fail('A price was returned');
        } catch (SpotPriceUnavailable $exception) {
            self::assertStringContainsString($reason, $exception->getMessage());
        }
    }

    #[Test]
    public function silverXausDoesNotAnswerIsUnavailable(): void
    {
        $this->expectException(SpotPriceUnavailable::class);

        self::provider(new MockHandler([new Response(status: 200, body: '{"xau": {"price": 98.76}}')]))->spotPrice(metal: Metal::Silver, currency: 'EUR');
    }

    #[Test]
    public function aUselessExchangeRateIsUnavailable(): void
    {
        $this->expectException(SpotPriceUnavailable::class);

        $answer = new Response(status: 200, body: '{"silver_usd_oz": 43.2, "fx_rate": 0}');

        self::provider(new MockHandler([$answer]))->spotPrice(metal: Metal::Silver, currency: 'EUR');
    }

    #[Test]
    public function platinumWithoutACandleIsUnavailable(): void
    {
        $this->expectException(SpotPriceUnavailable::class);

        self::provider(new MockHandler([new Response(status: 200, body: self::SPOT), new Response(status: 200, body: '{"points": []}')]))
            ->spotPrice(metal: Metal::Platinum, currency: 'EUR');
    }

    private static function provider(MockHandler $handler): XausSpotPriceProvider
    {
        return new XausSpotPriceProvider(new XausClient(new Client([
            'base_uri' => 'https://xaus.test/api/v1/',
            'handler' => HandlerStack::create($handler),
        ])));
    }
}

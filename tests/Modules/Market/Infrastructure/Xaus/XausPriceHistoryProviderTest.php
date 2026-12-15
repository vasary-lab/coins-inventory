<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Infrastructure\Xaus;

use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Modules\Market\Infrastructure\Xaus\XausClient;
use App\Modules\Market\Infrastructure\Xaus\XausPriceHistoryProvider;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class XausPriceHistoryProviderTest extends TestCase
{
    #[Test]
    public function aDollarHistoryIsPricedPerGram(): void
    {
        $closes = self::provider([self::chart([['2026-12-14', 3110.34768], ['2026-12-15', 3141.4511568]])])
            ->dailyCloses(metal: Metal::Gold, currency: 'USD', period: Period::Month);

        self::assertSame(['2026-12-14', '2026-12-15'], \array_map(static fn (DailyClose $close): string => $close->day->format('Y-m-d'), $closes));
        self::assertEqualsWithDelta(100.0, $closes[0]->pricePerGram, 0.000001);
        self::assertEqualsWithDelta(101.0, $closes[1]->pricePerGram, 0.000001);
    }

    #[Test]
    public function aEuroHistoryUsesEachDaysExchangeRateAndTheLastKnownOneOnAGap(): void
    {
        $gold = self::chart([['2026-12-12', 3110.34768], ['2026-12-13', 3110.34768], ['2026-12-14', 3110.34768]]);
        $eurusd = self::chart([['2026-12-12', 1.0], ['2026-12-14', 2.0]]);

        $closes = self::provider([$gold, $eurusd])->dailyCloses(metal: Metal::Gold, currency: 'EUR', period: Period::Month);

        self::assertEqualsWithDelta([100.0, 100.0, 50.0], \array_map(static fn (DailyClose $close): float => $close->pricePerGram, $closes), 0.000001);
    }

    #[Test]
    public function readsTheSymbolOfTheMetalAndTheRangeOfThePeriod(): void
    {
        $handler = new MockHandler([self::chart([['2026-12-15', 1.0]])]);

        self::provider(handler: $handler)->dailyCloses(metal: Metal::Platinum, currency: 'USD', period: Period::Year);

        $query = $handler->getLastRequest()?->getUri()->getQuery();
        self::assertSame('symbol=platinum&range=1y&interval=1d', $query);
    }

    #[Test]
    public function otherCurrenciesHaveNoHistory(): void
    {
        $this->expectException(PriceHistoryUnavailable::class);

        self::provider([self::chart([['2026-12-15', 1.0]])])->dailyCloses(metal: Metal::Gold, currency: 'CHF', period: Period::Month);
    }

    /**
     * @return iterable<string, array{Response}>
     */
    public static function brokenAnswers(): iterable
    {
        yield 'server error' => [new Response(status: 500)];
        yield 'not JSON' => [new Response(status: 200, body: '<html>')];
        yield 'no candles' => [new Response(status: 200, body: '{"points": []}')];
        yield 'candles without prices' => [new Response(status: 200, body: '{"points": [{"t": 1}, {"t": 2, "c": -1}]}')];
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('brokenAnswers')]
    public function aBrokenAnswerMeansThereIsNoHistory(Response $answer): void
    {
        $this->expectException(PriceHistoryUnavailable::class);

        self::provider([$answer])->dailyCloses(metal: Metal::Gold, currency: 'USD', period: Period::Month);
    }

    /**
     * @param list<array{string, float}> $closes day, close
     */
    private static function chart(array $closes): Response
    {
        $points = \array_map(
            static fn (array $close): array => ['t' => (int)\strtotime($close[0] . ' 12:00 UTC'), 'c' => $close[1]],
            $closes,
        );

        return new Response(status: 200, body: \json_encode(['points' => $points], \JSON_THROW_ON_ERROR));
    }

    /**
     * @param list<Response> $answers
     */
    private static function provider(array $answers = [], ?MockHandler $handler = null): XausPriceHistoryProvider
    {
        return new XausPriceHistoryProvider(
            xaus: new XausClient(new Client([
                'base_uri' => 'https://xaus.test/api/v1/',
                'handler' => HandlerStack::create($handler ?? new MockHandler($answers)),
            ])),
            logger: new NullLogger,
        );
    }
}

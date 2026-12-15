<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\Provider\PriceHistoryProvider;
use App\Modules\Market\Domain\ValueObject\Metal;
use Psr\Log\LoggerInterface;

/**
 * Daily closes from `chart` of xaus.com, which quotes every metal in US dollars per troy ounce. A price in euros is the
 * dollar price divided by that day's EURUSD close (the last known one on a day without a quote); no other currency has
 * a history, because xaus.com keeps no rates for them.
 */
final readonly class XausPriceHistoryProvider implements PriceHistoryProvider
{
    private const float GRAMS_PER_TROY_OUNCE = 31.1034768;

    public function __construct(private XausClient $xaus, private LoggerInterface $logger)
    {
    }

    public function name(): string
    {
        return 'xaus';
    }

    /**
     * @return list<DailyClose>
     * @throws PriceHistoryUnavailable
     */
    public function dailyCloses(Metal $metal, string $currency, Period $period): array
    {
        try {
            $closes = $this->closes(symbol: self::symbol($metal), period: $period);
            $rates = match ($currency) {
                'USD' => null,
                'EUR' => $this->closes(symbol: 'eurusd', period: $period),
                default => throw new PriceHistoryUnavailable(\sprintf('There is no price history in %s, only in USD and EUR', $currency)),
            };
        } catch (XausUnavailable $exception) {
            $this->logger->warning(
                message: 'XAUS price history for {metal} in {currency} is unavailable: {reason}',
                context: ['metal' => $metal->value, 'currency' => $currency, 'reason' => $exception->getMessage()],
            );

            throw new PriceHistoryUnavailable(message: $exception->getMessage(), previous: $exception);
        }

        $result = [];
        $rate = null === $rates
            ? 1.0
            : \reset($rates);

        foreach ($closes as $day => $dollarsPerOunce) {
            $rate = null === $rates ? 1.0 : $rates[$day] ?? $rate;
            $date = \DateTimeImmutable::createFromFormat(format: '!Y-m-d', datetime: $day, timezone: new \DateTimeZone('UTC'));

            if (false === $date) {
                throw new PriceHistoryUnavailable(\sprintf('XAUS gave a day that is not a date: "%s"', $day));
            }

            $result[] = new DailyClose(day: $date, pricePerGram: $dollarsPerOunce / self::GRAMS_PER_TROY_OUNCE / $rate);
        }

        return $result;
    }

    private static function symbol(Metal $metal): string
    {
        return match ($metal) {
            Metal::Gold => 'xau',
            Metal::Silver => 'silver',
            Metal::Platinum => 'platinum',
        };
    }

    private static function range(Period $period): string
    {
        return match ($period) {
            Period::Month => '1mo',
            Period::Quarter => '3mo',
            Period::HalfYear => '6mo',
            Period::Year => '1y',
            Period::FiveYears => '5y',
        };
    }

    /**
     * @return non-empty-array<string, float> UTC day (Y-m-d) => close, oldest first
     * @throws XausUnavailable
     */
    private function closes(string $symbol, Period $period): array
    {
        $answer = $this->xaus->get(uri: 'chart', query: ['symbol' => $symbol, 'range' => self::range($period), 'interval' => '1d']);
        $points = $answer->data['points'] ?? null;

        if (!\is_array($points)) {
            throw new XausUnavailable(\sprintf('XAUS answered without candles for "%s"', $symbol));
        }

        $closes = [];

        foreach ($points as $point) {
            $time = \is_array($point)
                ? $point['t'] ?? null
                : null;
            $close = \is_array($point)
                ? $point['c'] ?? null
                : null;

            if (!\is_int($time) || !(\is_int($close) || \is_float($close)) || 0.0 >= $close) {
                continue; // a candle without a time or a price says nothing
            }

            $closes[\gmdate('Y-m-d', $time)] = (float)$close;
        }

        if ([] === $closes) {
            throw new XausUnavailable(\sprintf('XAUS answered without usable candles for "%s"', $symbol));
        }

        \ksort($closes);

        return $closes;
    }
}

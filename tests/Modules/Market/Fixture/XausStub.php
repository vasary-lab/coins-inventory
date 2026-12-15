<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Fixture;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * Stands in for xaus.com in the test container, as the API behaves: `spot` has gold per gram in the asked currency and
 * silver in dollars per ounce with the exchange rate, `chart` has daily candles of platinum, silver, gold and EURUSD in
 * dollars per ounce. The rate is 1, so a price is the same in every currency. Defaults: gold 20.00, silver 0.50 and
 * platinum 25.00 per gram — unless a test says otherwise or takes the market down. It records the requests it answered.
 */
final class XausStub
{
    public const float DEFAULT_PRICE = 20.0;

    private const float OUNCE = 31.1034768;

    /**
     * @var list<RequestInterface>
     */
    public array $requests = [];

    private bool $down = false;

    /**
     * @var array<string, float> per gram, by metal
     */
    private array $prices = ['gold' => self::DEFAULT_PRICE, 'silver' => 0.5, 'platinum' => 25.0];

    /**
     * @throws \JsonException
     */
    public function __invoke(RequestInterface $request): PromiseInterface
    {
        $this->requests[] = $request;

        if ($this->down) {
            return Create::rejectionFor(new ConnectException(message: 'xaus.test is down', request: $request));
        }

        \parse_str($request->getUri()->getQuery(), $query);
        $currency = \is_string($query['currency'] ?? null)
            ? $query['currency']
            : 'EUR';
        $symbol = \is_string($query['symbol'] ?? null)
            ? $query['symbol']
            : '';
        $body = \str_ends_with($request->getUri()->getPath(), '/chart')
            ? $this->chart($symbol)
            : [
                'xau' => ['price' => $this->prices['gold'], 'currency' => $currency, 'unit' => 'gram'],
                'silver_usd_oz' => $this->prices['silver'] * self::OUNCE,
                'fx_rate' => 1,
            ];

        return Create::promiseFor(new Response(
            status: 200,
            headers: ['Content-Type' => 'application/json'],
            body: \json_encode($body, \JSON_THROW_ON_ERROR),
        ));
    }

    /**
     * Gold at $price per gram.
     */
    public function quote(float $price): void
    {
        $this->prices['gold'] = $price;
    }

    public function quoteMetal(string $metal, float $price): void
    {
        $this->prices[$metal] = $price;
    }

    public function goDown(): void
    {
        $this->down = true;
    }

    /**
     * Thirty daily candles ending today, rising by one dollar an ounce a day; EURUSD stays at 1.
     *
     * @return array<string, mixed>
     */
    private function chart(string $symbol): array
    {
        $metal = match ($symbol) {
            'xau' => 'gold',
            default => $symbol,
        };
        $base = \array_key_exists($metal, $this->prices)
            ? $this->prices[$metal] * self::OUNCE
            : 1.0;
        $today = (int)\strtotime('today 12:00 UTC');
        $points = [];

        for ($day = 29; $day >= 0; --$day) {
            $close = 'eurusd' === $symbol
                ? 1.0
                : $base - $day;
            $points[] = ['t' => $today - $day * 86400, 'o' => $close, 'h' => $close, 'l' => $close, 'c' => $close, 'v' => 0];
        }

        return ['symbol' => $symbol, 'currency' => 'USD', 'points' => $points];
    }
}

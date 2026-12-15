<?php

declare(strict_types=1);

namespace App\Modules\Market\Infrastructure\Xaus;

use App\Modules\Market\Domain\Provider\ProvidedPrice;
use App\Modules\Market\Domain\Provider\SpotPriceProvider;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * Spot prices from xaus.com, per gram of the pure metal in the asked currency.
 *
 * What xaus.com gives: gold per gram in any currency (`spot`, key `xau`); silver only in US dollars per troy ounce
 * (`spot`, `silver_usd_oz`) with the rate that converts dollars to the asked currency (`fx_rate`); platinum only in
 * US dollars per ounce, as the last daily candle of `chart?symbol=platinum`. Silver and platinum are converted here.
 */
final readonly class XausSpotPriceProvider implements SpotPriceProvider
{
    private const float GRAMS_PER_TROY_OUNCE = 31.1034768;

    public function __construct(private XausClient $xaus)
    {
    }

    public function name(): string
    {
        return 'xaus';
    }

    /**
     * @throws SpotPriceUnavailable
     */
    public function spotPrice(Metal $metal, string $currency): ProvidedPrice
    {
        $fresh = false;

        try {
            $price = $this->price(metal: $metal, currency: $currency, fresh: $fresh);
        } catch (\InvalidArgumentException | XausUnavailable $exception) {
            throw new SpotPriceUnavailable(message: $exception->getMessage(), previous: $exception);
        }

        return new ProvidedPrice(price: $price, fresh: $fresh);
    }

    /**
     * @param bool $fresh set to true when any of the requests reached xaus.com instead of the cache
     * @throws \InvalidArgumentException
     * @throws XausUnavailable
     */
    private function price(Metal $metal, string $currency, bool &$fresh): SpotPrice
    {
        $spot = $this->xaus->get(uri: 'spot', query: ['currency' => $currency, 'unit' => 'gram']);
        $fresh = $spot->fresh;

        if (Metal::Gold === $metal) {
            $gold = $spot->data['xau'] ?? null;
            $price = \is_array($gold)
                ? $gold['price'] ?? null
                : null;

            if (!\is_int($price) && !\is_float($price)) {
                throw new XausUnavailable('XAUS answered without a gold price');
            }

            return new SpotPrice(pricePerGram: (float)$price, currency: $currency);
        }

        $dollarsPerOunce = Metal::Silver === $metal
            ? $spot->number('silver_usd_oz')
            : $this->platinumDollarsPerOunce($fresh);
        $rate = $spot->number('fx_rate');

        if (0.0 >= $rate) {
            throw new XausUnavailable('XAUS gave no usable exchange rate for ' . $currency);
        }

        return new SpotPrice(pricePerGram: $dollarsPerOunce / self::GRAMS_PER_TROY_OUNCE * $rate, currency: $currency);
    }

    /**
     * @throws XausUnavailable
     */
    private function platinumDollarsPerOunce(bool &$fresh): float
    {
        $chart = $this->xaus->get(uri: 'chart', query: ['symbol' => 'platinum', 'range' => '5d', 'interval' => '1d']);
        $fresh = $fresh || $chart->fresh;
        $points = $chart->data['points'] ?? null;
        $last = \is_array($points) && [] !== $points
            ? \end($points)
            : null;
        $close = \is_array($last)
            ? $last['c'] ?? null
            : null;

        return (\is_int($close) || \is_float($close)) && 0.0 < $close
            ? (float)$close
            : throw new XausUnavailable('XAUS answered without a platinum price');
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Modules\Inventory\Infrastructure\Acl;

use App\Modules\Inventory\Application\ChartPeriod;
use App\Modules\Inventory\Application\Port\MetalPriceHistory;
use App\Modules\Inventory\Application\Port\MetalPrices;
use App\Modules\Inventory\Domain\ValueObject\Metal;
use App\Modules\Inventory\Infrastructure\Acl\MarketMetalPriceHistory;
use App\Modules\Inventory\Infrastructure\Acl\MarketMetalPrices;
use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Tests\Shared\Integration\RedisWebTestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The inventory reads its prices through the Market module, wired as in production up to the HTTP client.
 */
final class MarketMetalPricesTest extends RedisWebTestCase
{
    #[Test]
    public function readsThePriceFromTheMarket(): void
    {
        $this->xaus()->quote(98.76);

        $price = $this->prices()->pureMetalPerGram(metal: Metal::Gold, currency: 'CHF');

        self::assertSame(9876, $price?->price->amount);
        self::assertSame('CHF', $price->price->currency);
        self::assertSame('xaus', $price->source);
        $history = self::getContainer()->get(QuoteHistory::class);
        self::assertInstanceOf(QuoteHistory::class, $history);
        $recorded = $history->latest(offset: 0, limit: 10);
        self::assertCount(1, $recorded);
        self::assertSame(98.76, $recorded[0]->pricePerGram);
        self::assertSame('CHF', $recorded[0]->currency);
    }

    #[Test]
    public function noPriceWhenTheMarketIsDown(): void
    {
        $this->xaus()->goDown();

        self::assertNull($this->prices()->pureMetalPerGram(metal: Metal::Gold, currency: 'EUR'));
    }

    #[Test]
    public function readsThePriceHistoryFromTheMarket(): void
    {
        $history = self::getContainer()->get(MetalPriceHistory::class);
        self::assertInstanceOf(MarketMetalPriceHistory::class, $history);

        $prices = $history->dailyPrices(metal: Metal::Gold, currency: 'EUR', period: ChartPeriod::Month);

        self::assertNotNull($prices);
        self::assertSame('xaus', $prices->source);
        self::assertCount(30, $prices->prices);
        self::assertSame(\gmdate('Y-m-d'), $prices->prices[29]->day);
        self::assertEqualsWithDelta(20.0, $prices->prices[29]->pricePerGram, 0.000001);
        self::assertEqualsWithDelta(20.0 - 29 / 31.1034768, $prices->prices[0]->pricePerGram, 0.000001);
    }

    #[Test]
    public function noHistoryWhenTheMarketIsDown(): void
    {
        $this->xaus()->goDown();
        $history = self::getContainer()->get(MetalPriceHistory::class);
        self::assertInstanceOf(MetalPriceHistory::class, $history);

        self::assertNull($history->dailyPrices(metal: Metal::Gold, currency: 'EUR', period: ChartPeriod::Month));
    }

    private function prices(): MetalPrices
    {
        $prices = self::getContainer()->get(MetalPrices::class);
        self::assertInstanceOf(MarketMetalPrices::class, $prices);

        return $prices;
    }
}

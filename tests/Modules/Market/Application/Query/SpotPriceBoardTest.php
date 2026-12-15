<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application\Query;

use App\Modules\Market\Application\Query\SpotPriceBoard;
use App\Modules\Market\Domain\Repository\SpotPriceSource;
use App\Modules\Market\Domain\SourcedPrice;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SpotPriceBoardTest extends TestCase
{
    #[Test]
    public function answersThePriceOfAGramOfTheAlloy(): void
    {
        $board = new SpotPriceBoard(self::source(new SpotPrice(pricePerGram: 20.0, currency: 'USD')));

        $price = $board->pricePerGram(metal: 'gold', karat: 22, currency: 'USD');

        self::assertSame(1833, $price->amount);
        self::assertSame('USD', $price->currency);
        self::assertTrue($price->available);
        self::assertSame('xaus', $price->provider);
    }

    #[Test]
    public function answersZeroWhenTheMarketCannotBeAsked(): void
    {
        $board = new SpotPriceBoard(self::source(null));

        $price = $board->pricePerGram(metal: 'gold', karat: 24, currency: 'EUR');

        self::assertSame(0, $price->amount);
        self::assertFalse($price->available);
        self::assertNull($price->provider);
    }

    #[Test]
    public function refusesAnUnknownMetal(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SpotPriceBoard(self::source(null))->pricePerGram(metal: 'unobtainium', karat: 24, currency: 'EUR');
    }

    #[Test]
    public function refusesAKaratOutsideTheScale(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SpotPriceBoard(self::source(new SpotPrice(pricePerGram: 20.0, currency: 'EUR')))->pricePerGram(metal: 'gold', karat: 25, currency: 'EUR');
    }

    private static function source(?SpotPrice $price): SpotPriceSource
    {
        return new readonly class ($price) implements SpotPriceSource {
            public function __construct(private ?SpotPrice $price)
            {
            }

            public function spotPrice(Metal $metal, string $currency): SourcedPrice
            {
                return new SourcedPrice(price: $this->price ?? throw new SpotPriceUnavailable('down'), provider: 'xaus');
            }
        };
    }
}

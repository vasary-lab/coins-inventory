<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application;

use App\Modules\Market\Application\RecordQuotesHandler;
use App\Modules\Market\Domain\Repository\SpotPriceSource;
use App\Modules\Market\Domain\SourcedPrice;
use App\Modules\Market\Domain\SpotPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RecordQuotesHandlerTest extends TestCase
{
    #[Test]
    public function asksEveryMetalInEveryCurrencyAndReportsWhatFailed(): void
    {
        $source = new class implements SpotPriceSource {
            public function spotPrice(Metal $metal, string $currency): SourcedPrice
            {
                return Metal::Silver === $metal
                    ? throw new SpotPriceUnavailable('silver is down')
                    : new SourcedPrice(price: new SpotPrice(pricePerGram: 10.0, currency: $currency), provider: 'xaus');
            }
        };

        $recordings = new RecordQuotesHandler($source)(metals: [Metal::Gold, Metal::Silver], currencies: ['EUR', 'USD']);

        $outcomes = \array_map(
            static fn ($recording): array => [
                $recording->metal->value,
                $recording->currency,
                $recording->price?->pricePerGram,
                $recording->provider,
                $recording->failure,
            ],
            $recordings,
        );

        self::assertSame(
            [
                ['gold', 'EUR', 10.0, 'xaus', null],
                ['gold', 'USD', 10.0, 'xaus', null],
                ['silver', 'EUR', null, null, 'silver is down'],
                ['silver', 'USD', null, null, 'silver is down'],
            ],
            $outcomes,
        );
    }
}

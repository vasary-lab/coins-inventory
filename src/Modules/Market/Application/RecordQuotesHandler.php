<?php

declare(strict_types=1);

namespace App\Modules\Market\Application;

use App\Modules\Market\Domain\Repository\SpotPriceSource;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * Asks for the price of each metal in each currency, so that the requests land in the quote history. Meant for a
 * schedule: a price is recorded whenever the request reaches a provider and not its cache, so a run in a fresh
 * container records every price it asks that is not already answered by an earlier request of the same run.
 */
final readonly class RecordQuotesHandler
{
    public function __construct(private SpotPriceSource $prices)
    {
    }

    /**
     * @param list<Metal> $metals
     * @param list<string> $currencies ISO 4217
     * @return list<QuoteRecording> metal by metal, currency by currency
     */
    public function __invoke(array $metals, array $currencies): array
    {
        $recordings = [];

        foreach ($metals as $metal) {
            foreach ($currencies as $currency) {
                try {
                    $sourced = $this->prices->spotPrice(metal: $metal, currency: $currency);
                    $recordings[] = new QuoteRecording(
                        metal: $metal,
                        currency: $currency,
                        price: $sourced->price,
                        provider: $sourced->provider,
                        failure: null,
                    );
                } catch (SpotPriceUnavailable $exception) {
                    $recordings[] = new QuoteRecording(metal: $metal, currency: $currency, price: null, provider: null, failure: $exception->getMessage());
                }
            }
        }

        return $recordings;
    }
}

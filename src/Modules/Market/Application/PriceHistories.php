<?php

declare(strict_types=1);

namespace App\Modules\Market\Application;

use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\PriceSeries;
use App\Modules\Market\Domain\Provider\PriceHistoryProvider;
use App\Modules\Market\Domain\Provider\ProviderAssignment;
use App\Modules\Market\Domain\Repository\PriceHistorySource;
use App\Modules\Market\Domain\ValueObject\Metal;

/**
 * The price history from the providers the configuration assigns to the metal, asked in order until one has it; a metal
 * with none has no history.
 */
final readonly class PriceHistories implements PriceHistorySource
{
    /**
     * @var array<string, list<PriceHistoryProvider>> metal value => its providers in order
     */
    private array $providers;

    /**
     * @param iterable<PriceHistoryProvider> $providers
     * @param array<string, string|list<string>> $assignment metal value => provider name, or names in order
     * @throws \InvalidArgumentException when the assignment names a provider that does not exist
     */
    public function __construct(iterable $providers, array $assignment)
    {
        $this->providers = ProviderAssignment::resolve(providers: $providers, assignment: $assignment);
    }

    /**
     * @throws PriceHistoryUnavailable
     */
    public function series(Metal $metal, string $currency, Period $period): PriceSeries
    {
        $assigned = $this->providers[$metal->value] ?? throw new PriceHistoryUnavailable(\sprintf('No provider keeps the price history of %s', $metal->value));
        $failures = [];

        foreach ($assigned as $provider) {
            try {
                return new PriceSeries(
                    closes: $provider->dailyCloses(metal: $metal, currency: $currency, period: $period),
                    provider: $provider->name(),
                );
            } catch (PriceHistoryUnavailable $exception) {
                $failures[] = $provider->name() . ': ' . $exception->getMessage();
            }
        }

        throw new PriceHistoryUnavailable(\implode('; ', $failures));
    }
}

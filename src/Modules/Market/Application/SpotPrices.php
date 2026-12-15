<?php

declare(strict_types=1);

namespace App\Modules\Market\Application;

use App\Modules\Market\Domain\Provider\ProviderAssignment;
use App\Modules\Market\Domain\Provider\SpotPriceProvider;
use App\Modules\Market\Domain\Quote;
use App\Modules\Market\Domain\Repository\QuoteHistory;
use App\Modules\Market\Domain\Repository\SpotPriceSource;
use App\Modules\Market\Domain\SourcedPrice;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Domain\IdGenerator;
use Psr\Clock\ClockInterface;
use Psr\Log\LoggerInterface;

/**
 * The spot price from the providers the configuration assigns to the metal, asked in order until one answers, and the
 * record of the requests.
 *
 * Every request that reaches a provider — not an answer from the HTTP cache in front of it — is recorded in the quote
 * history, failed ones too, so a fallback shows there as a failure of the first provider followed by the answer of the
 * next. A history that cannot be written is logged and does not cost the caller its price.
 */
final readonly class SpotPrices implements SpotPriceSource
{
    /**
     * @var array<string, list<SpotPriceProvider>> metal value => its providers in order
     */
    private array $providers;

    /**
     * @param iterable<SpotPriceProvider> $providers
     * @param array<string, string|list<string>> $assignment metal value => provider name, or names in order
     * @throws \InvalidArgumentException when the assignment names a provider that does not exist
     */
    public function __construct(
        iterable $providers,
        array $assignment,
        private QuoteHistory $history,
        private IdGenerator $ids,
        private ClockInterface $clock,
        private LoggerInterface $logger,
    ) {
        $this->providers = ProviderAssignment::resolve(providers: $providers, assignment: $assignment);
    }

    /**
     * @throws SpotPriceUnavailable
     */
    public function spotPrice(Metal $metal, string $currency): SourcedPrice
    {
        $assigned = $this->providers[$metal->value] ?? throw new SpotPriceUnavailable(\sprintf('No provider is assigned to %s', $metal->value));
        $failures = [];

        foreach ($assigned as $provider) {
            $requestedAt = $this->clock->now();
            $started = \hrtime(true);

            try {
                $provided = $provider->spotPrice(metal: $metal, currency: $currency);
            } catch (SpotPriceUnavailable $exception) {
                $failures[] = $provider->name() . ': ' . $exception->getMessage();
                $this->logger->warning(
                    message: '{provider} has no {metal} price in {currency}: {reason}',
                    context: ['provider' => $provider->name(), 'metal' => $metal->value, 'currency' => $currency, 'reason' => $exception->getMessage()],
                );
                $this->record(fn (): Quote => Quote::failed(
                    id: $this->ids->generate(),
                    requestedAt: $requestedAt,
                    metal: $metal,
                    currency: $currency,
                    provider: $provider->name(),
                    failure: $exception->getMessage(),
                    durationMs: self::elapsedMs($started),
                ));

                continue;
            }

            if ($provided->fresh) {
                $this->record(fn (): Quote => Quote::answered(
                    id: $this->ids->generate(),
                    requestedAt: $requestedAt,
                    price: $provided->price,
                    metal: $metal,
                    provider: $provider->name(),
                    durationMs: self::elapsedMs($started),
                ));
            }

            return new SourcedPrice(price: $provided->price, provider: $provider->name());
        }

        throw new SpotPriceUnavailable(\implode('; ', $failures));
    }

    private static function elapsedMs(int|float $started): int
    {
        return (int)\round((\hrtime(true) - $started) / 1_000_000);
    }

    /**
     * @param \Closure(): Quote $quote
     */
    private function record(\Closure $quote): void
    {
        try {
            $this->history->record($quote());
        } catch (\Throwable $exception) {
            $this->logger->error(
                message: 'The quote history cannot be written: {reason}',
                context: ['reason' => $exception->getMessage(), 'exception' => $exception],
            );
        }
    }
}

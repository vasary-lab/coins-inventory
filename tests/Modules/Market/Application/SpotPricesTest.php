<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application;

use App\Modules\Market\Application\SpotPrices;
use App\Modules\Market\Domain\SpotPriceUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Shared\Infrastructure\Id\UuidV7IdGenerator;
use App\Tests\Modules\Market\Fixture\FakeSpotPriceProvider;
use App\Tests\Modules\Market\Fixture\InMemoryQuoteHistory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Clock\MockClock;

final class SpotPricesTest extends TestCase
{
    private InMemoryQuoteHistory $history;

    #[Test]
    public function eachMetalIsAskedOfItsOwnProvider(): void
    {
        $xaus = new FakeSpotPriceProvider(name: 'xaus', pricePerGram: 100.0);
        $other = new FakeSpotPriceProvider(name: 'other', pricePerGram: 1.5);
        $prices = $this->prices(providers: [$xaus, $other], assignment: ['gold' => 'xaus', 'silver' => 'other']);

        self::assertSame(100.0, $prices->spotPrice(metal: Metal::Gold, currency: 'EUR')->price->pricePerGram);
        self::assertSame(1.5, $prices->spotPrice(metal: Metal::Silver, currency: 'EUR')->price->pricePerGram);
        self::assertSame(['gold EUR'], $xaus->asked);
        self::assertSame(['silver EUR'], $other->asked);
        self::assertSame(['xaus', 'other'], \array_map(static fn ($quote): string => $quote->provider, $this->history->quotes));
    }

    #[Test]
    public function aProviderThatCannotAnswerIsFollowedByTheNextOne(): void
    {
        $down = new FakeSpotPriceProvider(name: 'first', pricePerGram: null);
        $up = new FakeSpotPriceProvider(name: 'second', pricePerGram: 99.0);
        $prices = $this->prices(providers: [$down, $up], assignment: ['gold' => ['first', 'second']]);

        $sourced = $prices->spotPrice(metal: Metal::Gold, currency: 'EUR');

        self::assertSame(99.0, $sourced->price->pricePerGram);
        self::assertSame('second', $sourced->provider);
        self::assertSame(
            [['first', 'first is down'], ['second', null]],
            \array_map(static fn ($quote): array => [$quote->provider, $quote->failure], $this->history->quotes),
            'the failure of the first and the answer of the second are both on record',
        );
    }

    #[Test]
    public function theNextProviderIsNotAskedWhenTheFirstAnswers(): void
    {
        $first = new FakeSpotPriceProvider(name: 'first', pricePerGram: 100.0);
        $second = new FakeSpotPriceProvider(name: 'second', pricePerGram: 99.0);
        $prices = $this->prices(providers: [$first, $second], assignment: ['gold' => ['first', 'second']]);

        self::assertSame('first', $prices->spotPrice(metal: Metal::Gold, currency: 'EUR')->provider);
        self::assertSame([], $second->asked);
    }

    #[Test]
    public function whenEveryProviderFailsTheReasonsOfAllAreGiven(): void
    {
        $prices = $this->prices(
            providers: [new FakeSpotPriceProvider(name: 'first', pricePerGram: null), new FakeSpotPriceProvider(name: 'second', pricePerGram: null)],
            assignment: ['gold' => ['first', 'second']],
        );

        try {
            $prices->spotPrice(metal: Metal::Gold, currency: 'EUR');
            self::fail('A price was returned');
        } catch (SpotPriceUnavailable $exception) {
            self::assertSame('first: first is down; second: second is down', $exception->getMessage());
            self::assertCount(2, $this->history->quotes);
        }
    }

    #[Test]
    public function aProviderListedTwiceIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->prices(providers: [new FakeSpotPriceProvider(name: 'first', pricePerGram: 1.0)], assignment: ['gold' => ['first', 'first']]);
    }

    #[Test]
    public function aMetalWithoutAProviderHasNoPrice(): void
    {
        $prices = $this->prices(providers: [new FakeSpotPriceProvider(name: 'xaus', pricePerGram: 100.0)], assignment: ['gold' => 'xaus']);

        try {
            $prices->spotPrice(metal: Metal::Platinum, currency: 'EUR');
            self::fail('A price was returned');
        } catch (SpotPriceUnavailable $exception) {
            self::assertStringContainsString('platinum', $exception->getMessage());
            self::assertSame([], $this->history->quotes, 'nothing was asked of anyone, so nothing is recorded');
        }
    }

    #[Test]
    public function aFailureIsRecordedWithTheProviderAndPassedOn(): void
    {
        $prices = $this->prices(providers: [new FakeSpotPriceProvider(name: 'xaus', pricePerGram: null)], assignment: ['gold' => 'xaus']);

        try {
            $prices->spotPrice(metal: Metal::Gold, currency: 'EUR');
            self::fail('A price was returned');
        } catch (SpotPriceUnavailable) {
            self::assertCount(1, $this->history->quotes);
            self::assertSame('xaus', $this->history->quotes[0]->provider);
            self::assertSame('xaus is down', $this->history->quotes[0]->failure);
        }
    }

    #[Test]
    public function anAnswerFromTheCacheIsNotRecorded(): void
    {
        $prices = $this->prices(
            providers: [new FakeSpotPriceProvider(name: 'xaus', pricePerGram: 100.0, fresh: false)],
            assignment: ['gold' => 'xaus'],
        );

        self::assertSame(100.0, $prices->spotPrice(metal: Metal::Gold, currency: 'EUR')->price->pricePerGram);
        self::assertSame([], $this->history->quotes);
    }

    #[Test]
    public function aBrokenHistoryDoesNotCostThePrice(): void
    {
        $this->history->broken = true;
        $prices = $this->prices(providers: [new FakeSpotPriceProvider(name: 'xaus', pricePerGram: 100.0)], assignment: ['gold' => 'xaus']);

        self::assertSame(100.0, $prices->spotPrice(metal: Metal::Gold, currency: 'EUR')->price->pricePerGram);
    }

    #[Test]
    public function anAssignmentToAProviderThatDoesNotExistIsRefusedAtOnce(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->prices(providers: [new FakeSpotPriceProvider(name: 'xaus', pricePerGram: 1.0)], assignment: ['gold' => 'gold-api']);
    }

    protected function setUp(): void
    {
        $this->history = new InMemoryQuoteHistory;
    }

    /**
     * @param list<FakeSpotPriceProvider> $providers
     * @param array<string, string|list<string>> $assignment
     */
    private function prices(array $providers, array $assignment): SpotPrices
    {
        return new SpotPrices(
            providers: $providers,
            assignment: $assignment,
            history: $this->history,
            ids: new UuidV7IdGenerator,
            clock: new MockClock(now: '2026-12-15 10:00:00', timezone: 'UTC'),
            logger: new NullLogger,
        );
    }
}

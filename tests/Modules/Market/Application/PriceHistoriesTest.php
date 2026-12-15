<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application;

use App\Modules\Market\Application\PriceHistories;
use App\Modules\Market\Domain\DailyClose;
use App\Modules\Market\Domain\Period;
use App\Modules\Market\Domain\PriceHistoryUnavailable;
use App\Modules\Market\Domain\ValueObject\Metal;
use App\Tests\Modules\Market\Fixture\FakePriceHistoryProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PriceHistoriesTest extends TestCase
{
    #[Test]
    public function eachMetalGetsItsHistoryFromItsOwnProvider(): void
    {
        $xaus = new FakePriceHistoryProvider(name: 'xaus', closes: [new DailyClose(day: new \DateTimeImmutable('2026-12-14'), pricePerGram: 100.0)]);
        $other = new FakePriceHistoryProvider(name: 'other', closes: [new DailyClose(day: new \DateTimeImmutable('2026-12-14'), pricePerGram: 1.5)]);
        $histories = new PriceHistories(providers: [$xaus, $other], assignment: ['gold' => 'xaus', 'silver' => 'other']);

        self::assertSame(100.0, $histories->series(metal: Metal::Gold, currency: 'EUR', period: Period::Month)->closes[0]->pricePerGram);
        self::assertSame(1.5, $histories->series(metal: Metal::Silver, currency: 'EUR', period: Period::Year)->closes[0]->pricePerGram);
        self::assertSame(['gold EUR 1m'], $xaus->asked);
        self::assertSame(['silver EUR 1y'], $other->asked);
    }

    #[Test]
    public function aProviderWithoutTheHistoryIsFollowedByTheNextOneWhichIsNamed(): void
    {
        $none = new FakePriceHistoryProvider(name: 'first', closes: null);
        $has = new FakePriceHistoryProvider(name: 'second', closes: [new DailyClose(day: new \DateTimeImmutable('2026-12-14'), pricePerGram: 7.0)]);
        $histories = new PriceHistories(providers: [$none, $has], assignment: ['gold' => ['first', 'second']]);

        $series = $histories->series(metal: Metal::Gold, currency: 'CHF', period: Period::Month);

        self::assertSame('second', $series->provider);
        self::assertSame(7.0, $series->closes[0]->pricePerGram);
        self::assertSame(['gold CHF 1m'], $none->asked);
    }

    #[Test]
    public function whenNoProviderHasTheHistoryTheReasonsOfAllAreGiven(): void
    {
        $histories = new PriceHistories(
            providers: [new FakePriceHistoryProvider(name: 'first', closes: null), new FakePriceHistoryProvider(name: 'second', closes: null)],
            assignment: ['gold' => ['first', 'second']],
        );

        try {
            $histories->series(metal: Metal::Gold, currency: 'EUR', period: Period::Month);
            self::fail('A series was returned');
        } catch (PriceHistoryUnavailable $exception) {
            self::assertSame('first: first keeps no history; second: second keeps no history', $exception->getMessage());
        }
    }

    #[Test]
    public function aMetalNoProviderKeepsHasNoHistory(): void
    {
        $histories = new PriceHistories(providers: [new FakePriceHistoryProvider(name: 'xaus', closes: [])], assignment: ['gold' => 'xaus']);

        $this->expectException(PriceHistoryUnavailable::class);

        $histories->series(metal: Metal::Platinum, currency: 'EUR', period: Period::Month);
    }

    #[Test]
    public function anAssignmentToAProviderThatDoesNotExistIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PriceHistories(providers: [], assignment: ['gold' => 'xaus']);
    }

    #[Test]
    public function anAssignmentOfAnUnknownMetalIsRefused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new PriceHistories(providers: [new FakePriceHistoryProvider(name: 'xaus', closes: [])], assignment: ['palladium' => 'xaus']);
    }
}

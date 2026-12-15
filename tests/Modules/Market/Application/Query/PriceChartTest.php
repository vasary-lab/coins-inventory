<?php

declare(strict_types=1);

namespace App\Tests\Modules\Market\Application\Query;

use App\Modules\Market\Application\PriceHistories;
use App\Modules\Market\Application\Query\PriceChart;
use App\Modules\Market\Domain\DailyClose;
use App\Tests\Modules\Market\Fixture\FakePriceHistoryProvider;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class PriceChartTest extends TestCase
{
    #[Test]
    public function answersTheDailyClosesAsPoints(): void
    {
        $chart = self::chart([
            new DailyClose(day: new \DateTimeImmutable('2026-12-14'), pricePerGram: 100.5),
            new DailyClose(day: new \DateTimeImmutable('2026-12-15'), pricePerGram: 101.0),
        ]);

        $series = $chart->daily(metal: 'gold', currency: 'EUR', period: '1m');

        self::assertTrue($series->available);
        self::assertSame('xaus', $series->provider);
        self::assertSame(
            [['2026-12-14', 100.5], ['2026-12-15', 101.0]],
            \array_map(static fn ($point): array => [$point->at, $point->pricePerGram], $series->points),
        );
    }

    #[Test]
    public function aMissingHistoryIsAnEmptyUnavailableSeries(): void
    {
        $series = self::chart(null)->daily(metal: 'gold', currency: 'EUR', period: '1y');

        self::assertFalse($series->available);
        self::assertNull($series->provider);
        self::assertSame([], $series->points);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unknown(): iterable
    {
        yield 'metal' => ['tin', '1m'];
        yield 'period' => ['gold', '2w'];
    }

    #[Test]
    #[DataProvider('unknown')]
    public function refusesWhatItDoesNotKnow(string $metal, string $period): void
    {
        $this->expectException(\InvalidArgumentException::class);

        self::chart([])->daily(metal: $metal, currency: 'EUR', period: $period);
    }

    /**
     * @param list<DailyClose>|null $closes
     */
    private static function chart(?array $closes): PriceChart
    {
        return new PriceChart(new PriceHistories(
            providers: [new FakePriceHistoryProvider(name: 'xaus', closes: $closes)],
            assignment: ['gold' => 'xaus'],
        ));
    }
}

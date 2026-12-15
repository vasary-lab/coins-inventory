<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Chart;

use App\Modules\Inventory\Contracts\Dto\ChartPointDto;
use App\Modules\Inventory\Contracts\Dto\HoldingDto;
use App\Modules\Inventory\Contracts\Dto\PriceChartDto;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\Chartjs\Builder\ChartBuilderInterface;
use Symfony\UX\Chartjs\Model\Chart;

/**
 * The line chart of the price of a gram of pure metal, with what a gram of the holding cost on average as a dashed line.
 * Chart.js takes plain data; the money format of the axis and the tooltips is set in the browser by the `price-chart`
 * Stimulus controller, which knows the currency and the locale.
 */
final readonly class PriceChartFactory
{
    private const string GOLD = '#c08a2e';

    private const string STONE = '#78716c';

    public function __construct(private ChartBuilderInterface $charts, private TranslatorInterface $translator)
    {
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function create(PriceChartDto $chart, HoldingDto $holding, string $locale): Chart
    {
        $dates = \IntlDateFormatter::create(locale: $locale, dateType: \IntlDateFormatter::NONE, timeType: \IntlDateFormatter::NONE, pattern: 'd MMM y');
        $labels = \array_map(static fn (ChartPointDto $point): string => self::label(point: $point, dates: $dates), $chart->points);
        $datasets = [[
            'label' => $this->translator->trans(id: 'chart.price', domain: 'inventory'),
            'data' => \array_map(static fn (ChartPointDto $point): float => \round($point->pricePerGram, 4), $chart->points),
            'borderColor' => self::GOLD,
            'backgroundColor' => 'rgba(192, 138, 46, 0.12)',
            'fill' => true,
            'tension' => 0.2,
            'borderWidth' => 2,
            'pointRadius' => 0,
            'pointHoverRadius' => 4,
            'pointHoverBackgroundColor' => self::GOLD,
        ]];

        if (0.0 < $holding->averagePurchasePerGram) {
            $datasets[] = [
                'label' => $this->translator->trans(id: 'chart.bought', domain: 'inventory'),
                'data' => \array_fill(0, \count($chart->points), \round($holding->averagePurchasePerGram / 100, 4)),
                'borderColor' => self::STONE,
                'borderDash' => [6, 6],
                'borderWidth' => 1.5,
                'fill' => false,
                'pointRadius' => 0,
                'pointHoverRadius' => 0,
            ];
        }

        return $this
            ->charts
            ->createChart(Chart::TYPE_LINE)
            ->setData(['labels' => $labels, 'datasets' => $datasets])
            ->setOptions([
                'responsive' => true,
                'maintainAspectRatio' => false,
                'locale' => $locale,
                'interaction' => ['mode' => 'index', 'intersect' => false],
                'plugins' => [
                    'legend' => ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'boxWidth' => 8, 'boxHeight' => 8]],
                    'tooltip' => ['padding' => 10, 'boxPadding' => 4],
                ],
                'scales' => [
                    'x' => ['grid' => ['display' => false], 'ticks' => ['maxTicksLimit' => 7, 'maxRotation' => 0, 'color' => self::STONE]],
                    'y' => ['grid' => ['color' => '#f5f5f4'], 'border' => ['display' => false], 'ticks' => ['color' => self::STONE]],
                ],
            ]);
    }

    /**
     * The day as the locale writes it ("15 дек. 2026"); the day as it is when it cannot be formatted.
     */
    private static function label(ChartPointDto $point, ?\IntlDateFormatter $dates): string
    {
        $day = \DateTimeImmutable::createFromFormat(format: '!Y-m-d', datetime: $point->day);

        return null === $dates || false === $day
            ? $point->day
            : (string)$dates->format($day);
    }
}

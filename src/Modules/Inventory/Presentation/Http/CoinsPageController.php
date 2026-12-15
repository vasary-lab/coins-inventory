<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Contracts\Dto\CoinDto;
use App\Modules\Inventory\Contracts\Dto\CoinOrder;
use App\Modules\Inventory\Contracts\Dto\HoldingDto;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Chart\PriceChartFactory;
use App\Modules\Inventory\Presentation\Form\CoinFilter;
use App\Modules\Inventory\Presentation\Form\CoinSorting;
use App\Shared\Presentation\PageWindow;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * The collection screen: the widgets and the price chart of each holding, then the filter and the table of the coins, which a click on a column header orders,
 * 25 to a page.
 */
#[AsController]
final readonly class CoinsPageController
{
    public const array PERIODS = ['1m', '3m', '6m', '1y', '5y'];

    private const string DEFAULT_PERIOD = '1y';

    private const int PER_PAGE = 25;

    public function __construct(
        private InventoryQueries $inventory,
        private PriceChartFactory $charts,
        private TranslatorInterface $translator,
        private UrlGeneratorInterface $urls,
        private Environment $twig,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     * @throws \Twig\Error\Error
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/', name: 'inventory_home', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $period = $request->query->getString(key: 'period', default: self::DEFAULT_PERIOD);
        $period = \in_array($period, self::PERIODS, true)
            ? $period
            : self::DEFAULT_PERIOD;
        $filter = CoinFilter::fromRequest($request);
        $holdings = $this->inventory->holdings();
        $sorting = CoinSorting::fromRequest($request);
        $coins = $this->inventory->coins(criteria: $filter->criteria, order: $sorting->order, descending: $sorting->descending);

        if (CoinOrder::Country === $sorting->order) {
            $coins = $this->byCountryName(coins: $coins, locale: $request->getLocale(), descending: $sorting->descending);
        }

        $matching = \count($coins);
        $pages = \max(1, (int)\ceil($matching / self::PER_PAGE));
        $page = \max(1, $request->query->getInt(key: 'page', default: 1));

        if ($page > $pages) {
            return new RedirectResponse($this->urls->generate(name: 'inventory_home', parameters: \array_merge($request->query->all(), ['page' => $pages])));
        }

        $charts = [];

        foreach ($holdings as $holding) {
            $chart = $this->inventory->priceChart(metal: $holding->metal, currency: $holding->currency, period: $period);
            $charts[self::key($holding)] = [
                'data' => $chart,
                'view' => $chart->available && [] !== $chart->points
                    ? $this->charts->create(chart: $chart, holding: $holding, locale: $request->getLocale())
                    : null,
            ];
        }

        return new Response($this->twig->render(name: '@Inventory/coins.html.twig', context: [
            'coins' => \array_slice($coins, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'matching' => $matching,
            'page' => $page,
            'pages' => $pages,
            'window' => PageWindow::of(page: $page, pages: $pages),
            'first' => ($page - 1) * self::PER_PAGE + 1,
            'totals' => self::totals($coins),
            'collection_size' => \array_sum(\array_map(static fn (HoldingDto $holding): int => $holding->coins, $holdings)),
            'nominals' => $this->inventory->nominals(),
            'filter' => $filter,
            'sorting' => $sorting,
            'link_query' => $filter->query() + $sorting->query(),
            'holdings' => $holdings,
            'charts' => $charts,
            'period' => $period,
            'periods' => self::PERIODS,
            'locale' => $request->getLocale(),
        ]));
    }

    /**
     * What the listed coins cost and are worth, per purchase currency.
     *
     * @param list<CoinDto> $coins
     * @return array<string, array{purchase: int, market: int}>
     */
    private static function totals(array $coins): array
    {
        $totals = [];

        foreach ($coins as $coin) {
            $totals[$coin->purchaseCurrency]['purchase'] = ($totals[$coin->purchaseCurrency]['purchase'] ?? 0) + $coin->purchasePrice;
            $totals[$coin->purchaseCurrency]['market'] = ($totals[$coin->purchaseCurrency]['market'] ?? 0) + $coin->marketValue;
        }

        \ksort($totals);

        return $totals;
    }

    /**
     * The coins ordered by the name of the country as the page shows it ("Австралия", "Великобритания", …); the sort is
     * stable, so the coins of one country stay in name order.
     *
     * @param list<CoinDto> $coins in name order
     * @return list<CoinDto>
     * @throws \InvalidArgumentException
     */
    private function byCountryName(array $coins, string $locale, bool $descending): array
    {
        $collator = new \Collator($locale);
        $names = [];

        foreach ($coins as $coin) {
            $names[$coin->country] ??= $this->translator->trans(id: 'country.' . $coin->country, domain: 'inventory', locale: $locale);
        }

        \usort($coins, static function (CoinDto $left, CoinDto $right) use ($collator, $names, $descending): int {
            $result = (int)$collator->compare(string1: $names[$left->country], string2: $names[$right->country]);

            return $descending
                ? -$result
                : $result;
        });

        return $coins;
    }

    private static function key(HoldingDto $holding): string
    {
        return $holding->metal . '|' . $holding->currency;
    }
}

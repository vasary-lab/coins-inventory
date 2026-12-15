<?php

declare(strict_types=1);

namespace App\Modules\Market\Presentation\Http;

use App\Modules\Market\Contracts\Query\MarketQuotes;
use App\Shared\Presentation\PageWindow;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * The record of every request made to the price providers, newest first, a page at a time.
 */
#[AsController]
final readonly class QuotesPageController
{
    private const int PER_PAGE = 25;

    public function __construct(private MarketQuotes $quotes, private UrlGeneratorInterface $urls, private Environment $twig)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     * @throws \Twig\Error\Error
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/quotes', name: 'market_quotes', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $page = \max(1, $request->query->getInt(key: 'page', default: 1));
        $quotes = $this->quotes->page(page: $page, perPage: self::PER_PAGE);

        if ($quotes->page > $quotes->pages) {
            return new RedirectResponse($this->urls->generate(name: 'market_quotes', parameters: ['page' => $quotes->pages]));
        }

        return new Response($this->twig->render(name: '@Market/quotes.html.twig', context: [
            'quotes' => $quotes,
            'window' => PageWindow::of(page: $quotes->page, pages: $quotes->pages),
            'first' => ($quotes->page - 1) * $quotes->perPage + 1,
        ]));
    }
}

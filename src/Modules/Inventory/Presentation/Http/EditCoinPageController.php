<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\CoinDetails;
use App\Modules\Inventory\Application\Command\UpdateCoin;
use App\Modules\Inventory\Application\Handler\UpdateCoinHandler;
use App\Modules\Inventory\Contracts\Query\InventoryQueries;
use App\Modules\Inventory\Presentation\Form\CoinForm;
use App\Modules\Inventory\Presentation\Form\CoinFormCheck;
use App\Shared\Domain\ConcurrencyConflict;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * The form that changes a coin. The form holds the purchase day only; when the day is left as it was, the recorded
 * time of the purchase is kept. It carries the version it was filled from: when the coin was changed since, nothing is
 * overwritten and the form says so (409).
 */
#[AsController]
final readonly class EditCoinPageController
{
    public function __construct(
        private InventoryQueries $inventory,
        private UpdateCoinHandler $updateCoin,
        private CoinFormCheck $check,
        private UrlGeneratorInterface $urls,
        private Environment $twig,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws NotFoundHttpException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \Twig\Error\Error
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/coins/{id}/edit', name: 'inventory_coin_edit', methods: ['GET', 'POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function __invoke(Request $request, string $id): Response
    {
        $coin = $this->inventory->coin($id) ?? throw new NotFoundHttpException(\sprintf('No coin "%s"', $id));

        if (!$request->isMethod('POST')) {
            return $this->render(form: CoinForm::of($coin), errors: [], id: $id, version: $coin->version, status: Response::HTTP_OK);
        }

        $form = CoinForm::submitted($request);
        $errors = $this->check->errors(request: $request, form: $form);

        if ([] !== $errors) {
            return $this->render(
                form: $form,
                errors: $errors,
                id: $id,
                version: $request->request->getInt('version'),
                status: Response::HTTP_UNPROCESSABLE_ENTITY,
            );
        }

        $details = $form->input()->toDetails();

        if (\str_starts_with($coin->purchaseDate, $details->purchaseDate)) {
            $details = self::withPurchaseDate(details: $details, purchaseDate: $coin->purchaseDate);
        }

        try {
            ($this->updateCoin)(new UpdateCoin(id: $id, coin: $details, expectedVersion: $request->request->getInt('version')));
        } catch (CoinNotFound $exception) {
            throw new NotFoundHttpException(message: $exception->getMessage(), previous: $exception);
        } catch (ConcurrencyConflict) {
            return $this->render(
                form: $form,
                errors: [CoinFormCheck::FORM => $this->translator->trans(id: 'form.error.conflict', domain: 'inventory')],
                id: $id,
                version: $coin->version,
                status: Response::HTTP_CONFLICT,
            );
        }

        $session = $request->getSession();

        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add(type: 'success', message: $this->translator->trans(id: 'flash.updated', domain: 'inventory'));
        }

        return new RedirectResponse(url: $this->urls->generate('inventory_home'), status: Response::HTTP_SEE_OTHER);
    }

    private static function withPurchaseDate(CoinDetails $details, string $purchaseDate): CoinDetails
    {
        return new CoinDetails(
            name: $details->name,
            description: $details->description,
            purchasePrice: $details->purchasePrice,
            purchaseCurrency: $details->purchaseCurrency,
            metal: $details->metal,
            weight: $details->weight,
            purity: $details->purity,
            nominal: $details->nominal,
            country: $details->country,
            year: $details->year,
            purchaseDate: $purchaseDate,
        );
    }

    /**
     * @param array<string, string> $errors
     * @throws \InvalidArgumentException
     * @throws \Twig\Error\Error
     */
    private function render(CoinForm $form, array $errors, string $id, int $version, int $status): Response
    {
        return new Response(
            content: $this->twig->render(name: '@Inventory/coin_form.html.twig', context: [
                'form' => $form,
                'errors' => $errors,
                'action' => $this->urls->generate(name: 'inventory_coin_edit', parameters: ['id' => $id]),
                'coin_id' => $id,
                'version' => $version,
            ]),
            status: $status,
        );
    }
}

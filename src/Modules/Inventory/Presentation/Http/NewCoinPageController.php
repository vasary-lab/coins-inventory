<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\Command\PlaceCoin;
use App\Modules\Inventory\Application\Handler\PlaceCoinHandler;
use App\Modules\Inventory\Presentation\Form\CoinForm;
use App\Modules\Inventory\Presentation\Form\CoinFormCheck;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;

/**
 * The form that adds a coin. An invalid form comes back with 422, as Turbo expects; a valid one redirects to the
 * collection with 303.
 */
#[AsController]
final readonly class NewCoinPageController
{
    public function __construct(
        private PlaceCoinHandler $placeCoin,
        private CoinFormCheck $check,
        private UrlGeneratorInterface $urls,
        private Environment $twig,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \LogicException
     * @throws \Random\RandomException
     * @throws \RuntimeException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \Twig\Error\Error
     */
    #[Route(path: '/coins/new', name: 'inventory_coin_new', methods: ['GET', 'POST'])]
    public function __invoke(Request $request): Response
    {
        if (!$request->isMethod('POST')) {
            return $this->render(form: CoinForm::empty(), errors: [], submission: \bin2hex(\random_bytes(16)), status: Response::HTTP_OK);
        }

        $form = CoinForm::submitted($request);
        $errors = $this->check->errors(request: $request, form: $form);
        // One token per form shown: sending the same form twice (a double click) places one coin. A missing or malformed
        // token is no token: the coin is placed, unprotected.
        $submission = $request->request->getString('submission');
        $submission = 1 === \preg_match('/^[0-9a-f]{32}$/', $submission)
            ? $submission
            : \bin2hex(\random_bytes(16));

        if ([] !== $errors) {
            return $this->render(form: $form, errors: $errors, submission: $submission, status: Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        ($this->placeCoin)(new PlaceCoin(coin: $form->input()->toDetails(), requestId: 'form:' . $submission));
        $session = $request->getSession();

        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add(type: 'success', message: $this->translator->trans(id: 'flash.placed', domain: 'inventory'));
        }

        return new RedirectResponse(url: $this->urls->generate('inventory_home'), status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, string> $errors
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     * @throws \Twig\Error\Error
     */
    private function render(CoinForm $form, array $errors, string $submission, int $status): Response
    {
        return new Response(
            content: $this->twig->render(name: '@Inventory/coin_form.html.twig', context: [
                'form' => $form,
                'errors' => $errors,
                'action' => $this->urls->generate('inventory_coin_new'),
                'coin_id' => null,
                'submission' => $submission,
                'version' => 0,
            ]),
            status: $status,
        );
    }
}

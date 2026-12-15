<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Presentation\Http;

use App\Modules\Inventory\Application\CoinNotFound;
use App\Modules\Inventory\Application\Command\RemoveCoin;
use App\Modules\Inventory\Application\Handler\RemoveCoinHandler;
use App\Modules\Inventory\Presentation\Form\CoinFormCheck;
use App\Shared\Domain\ConcurrencyConflict;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\FlashBagAwareSessionInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Removes a coin from the list's delete button (the browser asks for confirmation first).
 */
#[AsController]
final readonly class DeleteCoinPageController
{
    public function __construct(
        private RemoveCoinHandler $removeCoin,
        private CsrfTokenManagerInterface $csrf,
        private UrlGeneratorInterface $urls,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @throws AccessDeniedHttpException
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \UnexpectedValueException
     */
    #[Route(path: '/coins/{id}/delete', name: 'inventory_coin_delete', methods: ['POST'], requirements: ['id' => '[0-9a-fA-F-]{36}'])]
    public function __invoke(Request $request, string $id): Response
    {
        if (!$this->csrf->isTokenValid(new CsrfToken(id: CoinFormCheck::CSRF_ID, value: $request->request->getString('_csrf_token')))) {
            throw new AccessDeniedHttpException('The form is stale; reload the page.');
        }

        try {
            ($this->removeCoin)(new RemoveCoin(id: $id, expectedVersion: $request->request->getInt('version')));
            $flash = 'flash.removed';
        } catch (CoinNotFound) {
            $flash = 'flash.already_removed';
        } catch (ConcurrencyConflict) {
            $flash = 'flash.changed_meanwhile';
        }

        $session = $request->getSession();

        if ($session instanceof FlashBagAwareSessionInterface) {
            $session->getFlashBag()->add(type: 'success', message: $this->translator->trans(id: $flash, domain: 'inventory'));
        }

        return new RedirectResponse(url: $this->urls->generate('inventory_home'), status: Response::HTTP_SEE_OTHER);
    }
}

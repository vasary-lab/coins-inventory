<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http;

use App\Modules\Identity\Application\Port\IdentityProvider;
use App\Modules\Identity\Application\SignInAttempt;
use App\Modules\Identity\Application\SignInFailed;
use App\Modules\Identity\Infrastructure\Security\OidcAuthenticator;
use App\Modules\Identity\Infrastructure\Security\SignInSession;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

/**
 * Starts the sign-in: remembers the attempt and sends the browser to the identity provider.
 */
#[AsController]
final readonly class LoginController
{
    public function __construct(
        private IdentityProvider $provider,
        private SignInSession $attempts,
        private UrlGeneratorInterface $urls,
        private Security $security,
        private Environment $twig,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Random\RandomException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     * @throws \Twig\Error\Error
     */
    #[Route(path: '/login', name: 'identity_login', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        if (null !== $this->security->getUser()) {
            return new RedirectResponse($this->urls->generate('inventory_home'));
        }

        $attempt = SignInAttempt::start(
            $this->urls->generate(name: OidcAuthenticator::CALLBACK, referenceType: UrlGeneratorInterface::ABSOLUTE_URL),
        );

        try {
            $target = $this->provider->authorizationUrl($attempt);
        } catch (SignInFailed $exception) {
            return new Response(
                content: $this->twig->render(name: '@Identity/failed.html.twig', context: ['reason' => $exception->getMessage()]),
                status: Response::HTTP_BAD_GATEWAY,
            );
        }

        $this->attempts->remember(session: $request->getSession(), attempt: $attempt);

        return new RedirectResponse($target);
    }
}

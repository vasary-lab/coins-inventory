<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * The provider's answer is handled by OidcAuthenticator before this runs; the route only has to exist.
 * Reaching the controller means the visitor is already signed in.
 */
#[AsController]
final readonly class CallbackController
{
    public function __construct(private UrlGeneratorInterface $urls)
    {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     */
    #[Route(path: '/login/callback', name: 'identity_callback', methods: ['GET'])]
    public function __invoke(): RedirectResponse
    {
        return new RedirectResponse($this->urls->generate('inventory_home'));
    }
}

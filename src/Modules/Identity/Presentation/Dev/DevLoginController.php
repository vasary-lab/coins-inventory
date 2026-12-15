<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Dev;

use App\Modules\Identity\Infrastructure\Security\IdentityUser;
use App\Modules\Identity\Infrastructure\Security\OidcAuthenticator;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Signs in as a fixed developer, without Authentik. For local development only, and twice so: the route exists only in
 * the dev environment (config/routes/dev.yaml, `when@dev`), and the controller refuses to run in any other one, so
 * a mistake in routing cannot turn it into a way into a deployed application. The route is not under
 * Presentation/Http, which the route glob of config/routes.yaml scans.
 */
#[AsController]
final readonly class DevLoginController
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
        #[Autowire('%kernel.environment%')]
        private string $environment,
    ) {
    }

    /**
     * @throws \InvalidArgumentException
     * @throws NotFoundHttpException outside the dev environment
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     */
    public function __invoke(): RedirectResponse
    {
        if ('dev' !== $this->environment) {
            throw new NotFoundHttpException;
        }

        $this->security->login(
            user: new IdentityUser(subject: 'dev', email: 'dev@localhost', name: 'Developer'),
            authenticatorName: OidcAuthenticator::class,
            firewallName: 'main',
        );

        return new RedirectResponse($this->urls->generate('inventory_home'));
    }
}

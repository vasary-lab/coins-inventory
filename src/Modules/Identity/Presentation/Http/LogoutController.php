<?php

declare(strict_types=1);

namespace App\Modules\Identity\Presentation\Http;

use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The firewall's logout listener answers this route (with its CSRF check); the controller never runs.
 */
#[AsController]
final readonly class LogoutController
{
    /**
     * @throws \LogicException
     */
    #[Route(path: '/logout', name: 'identity_logout', methods: ['POST'])]
    public function __invoke(): never
    {
        throw new \LogicException('The firewall handles /logout.');
    }
}

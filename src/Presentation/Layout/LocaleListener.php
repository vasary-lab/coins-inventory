<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Puts the language a visitor chose on the request, before the translator and the formatters read it. The framework's
 * own locale listener runs at priority 16 and the translator's at 15; this one runs just before them, so a request
 * without the cookie keeps the default language. A cookie naming a language we do not have is ignored.
 *
 * The API and the MCP endpoint are for programs: they always answer in English (validation messages included), whatever
 * a cookie or the default says.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 17)]
final readonly class LocaleListener
{
    /**
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     */
    public function __invoke(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (Locales::isMachineInterface($event->getRequest()->getPathInfo())) {
            $event->getRequest()->setLocale(Locales::MACHINE);

            return;
        }

        $chosen = $event->getRequest()->cookies->get(Locales::COOKIE);

        if (!\is_string($chosen) || !Locales::isSupported($chosen)) {
            return;
        }

        $event->getRequest()->setLocale($chosen);
    }
}

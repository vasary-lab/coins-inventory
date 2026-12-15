<?php

declare(strict_types=1);

namespace App\Presentation\Layout;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Remembers the language a visitor chose, in a cookie for a year, and sends them back to the page they were on.
 * Open to everyone: the sign-in and error pages have the switch too. `next` must be a path of this site; anything else,
 * including a protocol-relative address, is replaced by the home page, so the route cannot be used to redirect elsewhere.
 */
#[AsController]
final readonly class SwitchLocaleController
{
    private const string LOCAL_PATH = '#^/(?![/\\\\])[^\r\n]*$#';

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     */
    #[Route(path: '/locale/{locale}', name: 'app_locale', requirements: ['locale' => 'ru|en'], methods: ['GET'])]
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        $next = $request->query->getString(key: 'next', default: '/');
        $response = new RedirectResponse(1 === \preg_match(self::LOCAL_PATH, $next) ? $next : '/');
        $response->headers->setCookie(Cookie::create(
            name: Locales::COOKIE,
            value: $locale,
            expire: new \DateTimeImmutable('+1 year'),
            path: '/',
            secure: $request->isSecure(),
            httpOnly: true,
            sameSite: Cookie::SAMESITE_LAX,
        ));

        return $response;
    }
}

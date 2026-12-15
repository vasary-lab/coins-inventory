<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Application\Admission;
use App\Modules\Identity\Application\Port\IdentityProvider;
use App\Modules\Identity\Application\SignInFailed;
use App\Modules\Identity\Domain\NotAMember;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;
use Twig\Environment;

/**
 * Handles the provider's answer on /login/callback: checks the state, exchanges the code, admits members of the
 * group. As entry point it sends a visitor who is not signed in to /login, which starts the trip.
 */
final class OidcAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    use TargetPathTrait;

    public const string CALLBACK = 'identity_callback';

    private const string FIREWALL = 'main';

    private const string NOT_A_MEMBER = 'not_a_member';

    public function __construct(
        private readonly IdentityProvider $provider,
        private readonly Admission $admission,
        private readonly SignInSession $attempts,
        private readonly UrlGeneratorInterface $urls,
        private readonly Environment $twig,
    ) {
    }

    public function supports(Request $request): bool
    {
        return self::CALLBACK === $request->attributes->get('_route');
    }

    /**
     * @throws CustomUserMessageAuthenticationException
     * @throws \Symfony\Component\HttpFoundation\Exception\BadRequestException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     */
    public function authenticate(Request $request): Passport
    {
        $attempt = $this->attempts->take($request->getSession());
        $state = $request->query->getString('state');
        $code = $request->query->getString('code');

        if (null === $attempt || '' === $state || !$attempt->answers($state)) {
            throw new CustomUserMessageAuthenticationException('The sign-in answer does not belong to this browser.');
        }

        if ('' === $code) {
            throw new CustomUserMessageAuthenticationException(
                \sprintf('The provider refused: %s', $request->query->getString(key: 'error', default: 'no code')),
            );
        }

        try {
            $member = $this->admission->admit($this->provider->member(attempt: $attempt, code: $code));
        } catch (NotAMember) {
            throw new CustomUserMessageAuthenticationException(self::NOT_A_MEMBER);
        } catch (SignInFailed $exception) {
            throw new CustomUserMessageAuthenticationException($exception->getMessage());
        }

        return new SelfValidatingPassport(new UserBadge(
            userIdentifier: $member->subject,
            userLoader: static fn (): IdentityUser => IdentityUser::of($member),
        ));
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     */
    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        $target = $this->getTargetPath(session: $request->getSession(), firewallName: $firewallName);
        $this->removeTargetPath(session: $request->getSession(), firewallName: $firewallName);

        return new RedirectResponse($target ?? $this->urls->generate('inventory_home'));
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Twig\Error\Error
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $refused = self::NOT_A_MEMBER === $exception->getMessageKey();

        return new Response(
            content: $this->twig->render(
                name: $refused ? '@Identity/denied.html.twig' : '@Identity/failed.html.twig',
                context: ['reason' => $exception->getMessageKey()],
            ),
            status: $refused ? Response::HTTP_FORBIDDEN : Response::HTTP_UNAUTHORIZED,
        );
    }

    /**
     * @throws \InvalidArgumentException
     * @throws \Symfony\Component\HttpFoundation\Exception\SessionNotFoundException
     * @throws \Symfony\Component\Routing\Exception\InvalidParameterException
     * @throws \Symfony\Component\Routing\Exception\MissingMandatoryParametersException
     * @throws \Symfony\Component\Routing\Exception\RouteNotFoundException
     */
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        if ($request->hasSession() && $request->isMethodSafe() && !$request->isXmlHttpRequest()) {
            $this->saveTargetPath(session: $request->getSession(), firewallName: self::FIREWALL, uri: $request->getUri());
        }

        return new RedirectResponse($this->urls->generate('identity_login'));
    }
}

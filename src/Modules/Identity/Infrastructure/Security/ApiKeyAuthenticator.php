<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

/**
 * The API and the MCP endpoint take "Authorization: Bearer <API_KEY>". Every request is checked; an empty
 * configured key refuses everything rather than letting everything in.
 */
final class ApiKeyAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    private const string PREFIX = 'Bearer ';

    public function __construct(private readonly string $apiKey)
    {
    }

    public function supports(Request $request): bool
    {
        return true;
    }

    /**
     * @throws CustomUserMessageAuthenticationException
     */
    public function authenticate(Request $request): Passport
    {
        $header = (string)$request->headers->get('Authorization');
        $given = \str_starts_with($header, self::PREFIX)
            ? \substr($header, \strlen(self::PREFIX))
            : '';

        if ('' === $this->apiKey || '' === $given || !\hash_equals($this->apiKey, $given)) {
            throw new CustomUserMessageAuthenticationException('A valid API key is required: Authorization: Bearer <key>.');
        }

        return new SelfValidatingPassport(new UserBadge(userIdentifier: 'api', userLoader: static fn (): ApiClient => new ApiClient));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return null;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return self::unauthorized($exception->getMessageKey());
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return self::unauthorized('A valid API key is required: Authorization: Bearer <key>.');
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function unauthorized(string $message): JsonResponse
    {
        return new JsonResponse(
            data: ['error' => $message],
            status: Response::HTTP_UNAUTHORIZED,
            headers: ['WWW-Authenticate' => 'Bearer'],
        );
    }
}

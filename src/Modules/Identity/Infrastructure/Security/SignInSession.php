<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use App\Modules\Identity\Application\SignInAttempt;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Keeps the attempt in flight in the session, and hands it back once: a replayed answer finds nothing.
 */
final readonly class SignInSession
{
    private const string KEY = 'identity.sign_in';

    public function remember(SessionInterface $session, SignInAttempt $attempt): void
    {
        $session->set(name: self::KEY, value: [
            'state' => $attempt->state,
            'code_verifier' => $attempt->codeVerifier,
            'redirect_uri' => $attempt->redirectUri,
        ]);
    }

    public function take(SessionInterface $session): ?SignInAttempt
    {
        $stored = $session->remove(self::KEY);

        if (
            !\is_array($stored)
            || !\is_string($stored['state'] ?? null)
            || !\is_string($stored['code_verifier'] ?? null)
            || !\is_string($stored['redirect_uri'] ?? null)
        ) {
            return null;
        }

        return SignInAttempt::resume(
            state: $stored['state'],
            codeVerifier: $stored['code_verifier'],
            redirectUri: $stored['redirect_uri'],
        );
    }
}

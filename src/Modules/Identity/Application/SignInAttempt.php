<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

/**
 * One trip to the identity provider and back: the state that ties the answer to this browser and the PKCE
 * verifier that ties the code to this attempt. Both stay in the session until the provider answers.
 */
final readonly class SignInAttempt
{
    private function __construct(
        public string $state,
        public string $codeVerifier,
        public string $redirectUri,
    ) {
    }

    /**
     * @throws \Random\RandomException
     */
    public static function start(string $redirectUri): self
    {
        return new self(
            state: self::random(),
            codeVerifier: self::random(),
            redirectUri: $redirectUri,
        );
    }

    public static function resume(string $state, string $codeVerifier, string $redirectUri): self
    {
        return new self(state: $state, codeVerifier: $codeVerifier, redirectUri: $redirectUri);
    }

    /**
     * PKCE S256: base64url(sha256(verifier)) without padding.
     */
    public function codeChallenge(): string
    {
        return self::base64Url(\hash(algo: 'sha256', data: $this->codeVerifier, binary: true));
    }

    public function answers(string $state): bool
    {
        return \hash_equals($this->state, $state);
    }

    /**
     * @throws \Random\RandomException
     */
    private static function random(): string
    {
        return self::base64Url(\random_bytes(32));
    }

    private static function base64Url(string $bytes): string
    {
        return \rtrim(\strtr(\base64_encode($bytes), '+/', '-_'), '=');
    }
}

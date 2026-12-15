<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application\Port;

use App\Modules\Identity\Application\SignInAttempt;
use App\Modules\Identity\Application\SignInFailed;
use App\Modules\Identity\Domain\Member;

/**
 * The OpenID Connect provider people sign in with.
 */
interface IdentityProvider
{
    /**
     * Where to send the browser to sign in.
     *
     * @throws SignInFailed when the provider cannot be asked
     */
    public function authorizationUrl(SignInAttempt $attempt): string;

    /**
     * Exchanges the code the provider sent back for the person it signed in.
     *
     * @throws SignInFailed
     */
    public function member(SignInAttempt $attempt, string $code): Member;
}

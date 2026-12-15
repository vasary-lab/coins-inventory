<?php

declare(strict_types=1);

namespace App\Tests\Modules\Identity\Application;

use App\Modules\Identity\Application\SignInAttempt;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SignInAttemptTest extends TestCase
{
    #[Test]
    public function derivesTheS256ChallengeOfRfc7636(): void
    {
        $attempt = SignInAttempt::resume(
            state: 'state',
            codeVerifier: 'dBjftJeZ4CVP-mB92K27uhbUJU1p1r_wW1gFWFOEjXk',
            redirectUri: 'https://coins.test/login/callback',
        );

        self::assertSame('E9Melhoa2OwvFrEMTJguCHaoeK1t8URWbuGJSstw-cM', $attempt->codeChallenge());
    }

    #[Test]
    public function startsWithFreshUnguessableValues(): void
    {
        $first = SignInAttempt::start('https://coins.test/login/callback');
        $second = SignInAttempt::start('https://coins.test/login/callback');

        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $first->state);
        self::assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $first->codeVerifier);
        self::assertNotSame($first->state, $second->state);
        self::assertNotSame($first->state, $first->codeVerifier);
    }

    #[Test]
    public function recognisesOnlyItsOwnState(): void
    {
        $attempt = SignInAttempt::resume(state: 'abc', codeVerifier: 'v', redirectUri: 'https://coins.test/login/callback');

        self::assertTrue($attempt->answers('abc'));
        self::assertFalse($attempt->answers('abd'));
        self::assertFalse($attempt->answers(''));
    }
}

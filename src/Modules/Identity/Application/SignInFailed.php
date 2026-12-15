<?php

declare(strict_types=1);

namespace App\Modules\Identity\Application;

/**
 * The identity provider did not confirm who signed in: a refused code, an unreachable endpoint, a broken answer.
 */
final class SignInFailed extends \RuntimeException
{
}

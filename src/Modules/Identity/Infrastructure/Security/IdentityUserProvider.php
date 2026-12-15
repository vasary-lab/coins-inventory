<?php

declare(strict_types=1);

namespace App\Modules\Identity\Infrastructure\Security;

use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * There is no user store: the session holds the user the provider vouched for, and the authenticators build theirs
 * themselves. Loading a user by identifier is therefore never possible.
 *
 * @implements UserProviderInterface<IdentityUser|ApiClient>
 */
final readonly class IdentityUserProvider implements UserProviderInterface
{
    /**
     * @throws UnsupportedUserException
     */
    public function refreshUser(UserInterface $user): UserInterface
    {
        return $user instanceof IdentityUser || $user instanceof ApiClient
            ? $user
            : throw new UnsupportedUserException(\sprintf('"%s" is not a user of this application', $user::class));
    }

    public function supportsClass(string $class): bool
    {
        return IdentityUser::class === $class || ApiClient::class === $class;
    }

    /**
     * @throws UserNotFoundException always
     */
    public function loadUserByIdentifier(string $identifier): UserInterface
    {
        throw new UserNotFoundException(\sprintf('Users are not stored; "%s" signs in through the provider', $identifier));
    }
}
